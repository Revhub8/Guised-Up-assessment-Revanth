import asyncio
import math
import sys
from types import ModuleType
from typing import Any

import httpx
import pytest

from app.config import MOCK_MODEL_NAME, MODEL_NAME, Settings
from app.main import create_app


def request(
    method: str,
    path: str,
    payload: dict[str, Any] | None = None,
    settings: Settings | None = None,
) -> httpx.Response:
    async def send() -> httpx.Response:
        application = create_app(settings or Settings(driver="mock"))
        transport = httpx.ASGITransport(app=application)

        async with application.router.lifespan_context(application), httpx.AsyncClient(
            transport=transport,
            base_url="http://embedding-service.test",
        ) as client:
            return await client.request(method, path, json=payload)

    return asyncio.run(send())


def test_health_reports_ready_mock_driver() -> None:
    response = request("GET", "/health")

    assert response.status_code == 200
    assert response.json() == {
        "status": "ok",
        "driver": "mock",
        "model": MOCK_MODEL_NAME,
        "dimensions": 384,
        "ready": True,
        "semantic": False,
        "detail": "Mock vectors are deterministic and explicitly non-semantic.",
    }


def test_embed_rejects_blank_text() -> None:
    response = request("POST", "/embed", {"text": "   "})

    assert response.status_code == 422


def test_mock_embedding_has_exactly_384_dimensions() -> None:
    response = request("POST", "/embed", {"text": "A small honest story from today."})

    assert response.status_code == 200
    assert response.json()["dimensions"] == 384
    assert response.json()["model"] == MOCK_MODEL_NAME
    assert response.json()["driver"] == "mock"
    assert len(response.json()["embedding"]) == 384


def test_mock_embedding_is_normalized() -> None:
    response = request("POST", "/embed", {"text": "A normalized test vector."})
    embedding = response.json()["embedding"]
    magnitude = math.sqrt(sum(value * value for value in embedding))

    assert math.isclose(magnitude, 1.0, rel_tol=1e-12, abs_tol=1e-12)


def test_mock_embedding_is_deterministic() -> None:
    payload = {"text": "The same text must always produce the same mock vector."}

    first = request("POST", "/embed", payload).json()["embedding"]
    second = request("POST", "/embed", payload).json()["embedding"]

    assert first == second


def test_sentence_transformer_reports_real_model_identifier(
    monkeypatch: pytest.MonkeyPatch,
) -> None:
    class FakeEncoded:
        def tolist(self) -> list[float]:
            return [1.0] + [0.0] * 383

    class FakeSentenceTransformer:
        def __init__(self, model_name: str) -> None:
            assert model_name == MODEL_NAME

        def get_sentence_embedding_dimension(self) -> int:
            return 384

        def encode(
            self,
            text: str,
            *,
            normalize_embeddings: bool,
            convert_to_numpy: bool,
        ) -> FakeEncoded:
            assert text
            assert normalize_embeddings
            assert convert_to_numpy

            return FakeEncoded()

    fake_module = ModuleType("sentence_transformers")
    fake_module.__dict__["SentenceTransformer"] = FakeSentenceTransformer
    monkeypatch.setitem(sys.modules, "sentence_transformers", fake_module)

    response = request(
        "POST",
        "/embed",
        {"text": "Metadata contract test."},
        Settings(driver="sentence_transformer"),
    )

    assert response.status_code == 200
    assert response.json()["model"] == MODEL_NAME
    assert response.json()["driver"] == "sentence_transformer"
