from typing import Annotated, Literal

from pydantic import BaseModel, Field, field_validator

from app.config import DIMENSIONS, MAX_TEXT_LENGTH


class EmbedRequest(BaseModel):
    text: Annotated[str, Field(min_length=1, max_length=MAX_TEXT_LENGTH)]

    @field_validator("text")
    @classmethod
    def reject_blank_text(cls, value: str) -> str:
        normalized = value.strip()

        if not normalized:
            raise ValueError("Text must contain at least one non-whitespace character.")

        return normalized


class EmbedResponse(BaseModel):
    embedding: Annotated[list[float], Field(min_length=DIMENSIONS, max_length=DIMENSIONS)]
    dimensions: int
    model: str
    driver: Literal["sentence_transformer", "mock"]


class HealthResponse(BaseModel):
    status: Literal["ok", "unavailable"]
    driver: Literal["sentence_transformer", "mock"]
    model: str
    dimensions: int
    ready: bool
    semantic: bool
    detail: str | None = None

