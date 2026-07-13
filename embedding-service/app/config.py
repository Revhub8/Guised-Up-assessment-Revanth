import os
from dataclasses import dataclass
from typing import Literal, cast

DriverName = Literal["sentence_transformer", "mock"]

MODEL_NAME = "sentence-transformers/all-MiniLM-L6-v2"
MOCK_MODEL_NAME = "mock-deterministic-v1"
DIMENSIONS = 384
MAX_TEXT_LENGTH = 5_000
SUPPORTED_DRIVERS = {"sentence_transformer", "mock"}


@dataclass(frozen=True, slots=True)
class Settings:
    driver: DriverName = "sentence_transformer"
    model_name: str = MODEL_NAME
    dimensions: int = DIMENSIONS
    max_text_length: int = MAX_TEXT_LENGTH

    @property
    def reported_model_name(self) -> str:
        return MOCK_MODEL_NAME if self.driver == "mock" else self.model_name

    @classmethod
    def from_environment(cls) -> "Settings":
        driver = os.getenv("EMBEDDING_DRIVER", "sentence_transformer").strip().lower()

        if driver not in SUPPORTED_DRIVERS:
            supported = ", ".join(sorted(SUPPORTED_DRIVERS))
            raise ValueError(f"Unsupported EMBEDDING_DRIVER '{driver}'. Use one of: {supported}.")

        return cls(driver=cast(DriverName, driver))
