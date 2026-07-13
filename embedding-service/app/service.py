from app.config import Settings
from app.drivers import EmbeddingDriver, build_driver


class EmbeddingService:
    def __init__(self, settings: Settings) -> None:
        self.settings = settings
        self.driver: EmbeddingDriver = build_driver(settings)

    def embed(self, text: str) -> list[float]:
        return self.driver.embed(text)

