import math
from hashlib import sha256
from typing import Any, Protocol

from app.config import MOCK_MODEL_NAME, DriverName, Settings


class DriverLoadError(RuntimeError):
    """Raised when an embedding driver cannot be initialized."""


class EmbeddingGenerationError(RuntimeError):
    """Raised when a driver cannot produce a valid embedding."""


class EmbeddingDriver(Protocol):
    name: DriverName
    model_name: str
    semantic: bool

    def embed(self, text: str) -> list[float]: ...


def normalize(values: list[float], dimensions: int) -> list[float]:
    if len(values) != dimensions:
        raise EmbeddingGenerationError(
            f"Driver returned {len(values)} dimensions; expected {dimensions}."
        )

    if not all(math.isfinite(value) for value in values):
        raise EmbeddingGenerationError("Driver returned a non-finite embedding value.")

    magnitude = math.sqrt(sum(value * value for value in values))

    if magnitude == 0:
        raise EmbeddingGenerationError("Driver returned a zero-magnitude embedding.")

    return [value / magnitude for value in values]


class MockEmbeddingDriver:
    """Deterministic test driver. Its vectors are intentionally non-semantic."""

    name: DriverName = "mock"
    model_name = MOCK_MODEL_NAME
    semantic = False

    def __init__(self, dimensions: int) -> None:
        self._dimensions = dimensions

    def embed(self, text: str) -> list[float]:
        values: list[float] = []
        counter = 0
        encoded_text = text.encode("utf-8")

        while len(values) < self._dimensions:
            digest = sha256(encoded_text + counter.to_bytes(4, "big")).digest()

            for offset in range(0, len(digest), 4):
                raw_value = int.from_bytes(digest[offset : offset + 4], "big")
                values.append((raw_value / 0xFFFFFFFF) * 2.0 - 1.0)

                if len(values) == self._dimensions:
                    break

            counter += 1

        return normalize(values, self._dimensions)


class SentenceTransformerDriver:
    """CPU-compatible sentence-transformer driver loaded once at app startup."""

    name: DriverName = "sentence_transformer"
    semantic = True

    def __init__(self, model_name: str, dimensions: int) -> None:
        self.model_name = model_name

        try:
            from sentence_transformers import SentenceTransformer
        except ImportError as exception:
            raise DriverLoadError(
                "sentence-transformers is not installed; use EMBEDDING_DRIVER=mock "
                "only for explicitly non-semantic local testing."
            ) from exception

        try:
            self._model: Any = SentenceTransformer(model_name)
        except Exception as exception:
            raise DriverLoadError(f"Unable to load embedding model '{model_name}'.") from exception

        self._dimensions = dimensions
        model_dimensions = self._model.get_sentence_embedding_dimension()

        if model_dimensions != dimensions:
            raise DriverLoadError(
                f"Model reports {model_dimensions} dimensions; expected {dimensions}."
            )

    def embed(self, text: str) -> list[float]:
        try:
            encoded = self._model.encode(
                text,
                normalize_embeddings=True,
                convert_to_numpy=True,
            )
            values = [float(value) for value in encoded.tolist()]
        except Exception as exception:
            raise EmbeddingGenerationError(
                "The sentence-transformer failed to encode text."
            ) from exception

        return normalize(values, self._dimensions)


def build_driver(settings: Settings) -> EmbeddingDriver:
    if settings.driver == "mock":
        return MockEmbeddingDriver(settings.dimensions)

    if settings.driver == "sentence_transformer":
        return SentenceTransformerDriver(settings.model_name, settings.dimensions)

    raise DriverLoadError(f"Unsupported embedding driver '{settings.driver}'.")
