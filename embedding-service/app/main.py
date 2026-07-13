import logging
from collections.abc import AsyncIterator
from contextlib import asynccontextmanager

from fastapi import FastAPI, HTTPException, Request, status

from app.config import Settings
from app.drivers import EmbeddingGenerationError
from app.schemas import EmbedRequest, EmbedResponse, HealthResponse
from app.service import EmbeddingService

logger = logging.getLogger(__name__)


def create_app(configured_settings: Settings | None = None) -> FastAPI:
    @asynccontextmanager
    async def lifespan(application: FastAPI) -> AsyncIterator[None]:
        settings = configured_settings or Settings.from_environment()
        application.state.settings = settings
        application.state.embedding_service = None
        application.state.startup_error = None

        try:
            application.state.embedding_service = EmbeddingService(settings)
        except Exception as exception:
            application.state.startup_error = str(exception)
            logger.exception("Embedding driver failed to initialize.")

        yield

    application = FastAPI(title="Guised Up Embedding Service", lifespan=lifespan)

    @application.get("/health", response_model=HealthResponse)
    async def health(request: Request) -> HealthResponse:
        settings: Settings = request.app.state.settings
        service: EmbeddingService | None = request.app.state.embedding_service
        ready = service is not None
        driver = service.driver.name if service else settings.driver
        model_name = service.driver.model_name if service else settings.reported_model_name

        detail = request.app.state.startup_error
        if ready and driver == "mock":
            detail = "Mock vectors are deterministic and explicitly non-semantic."

        return HealthResponse(
            status="ok" if ready else "unavailable",
            driver=driver,
            model=model_name,
            dimensions=settings.dimensions,
            ready=ready,
            semantic=ready and driver == "sentence_transformer",
            detail=detail,
        )

    @application.post("/embed", response_model=EmbedResponse)
    async def embed(payload: EmbedRequest, request: Request) -> EmbedResponse:
        settings: Settings = request.app.state.settings
        service: EmbeddingService | None = request.app.state.embedding_service

        if service is None:
            raise HTTPException(
                status_code=status.HTTP_503_SERVICE_UNAVAILABLE,
                detail="Embedding driver is not ready.",
            )

        try:
            embedding = service.embed(payload.text)
        except EmbeddingGenerationError as exception:
            logger.exception("Embedding generation failed.")
            raise HTTPException(
                status_code=status.HTTP_503_SERVICE_UNAVAILABLE,
                detail="Embedding generation failed.",
            ) from exception

        return EmbedResponse(
            embedding=embedding,
            dimensions=settings.dimensions,
            model=service.driver.model_name,
            driver=service.driver.name,
        )

    return application


app = create_app()
