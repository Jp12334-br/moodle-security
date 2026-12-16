import os


def limit(name: str, default: int, maximum: int) -> int:
    value = int(os.getenv(f"ASSESSMENT_{name}", str(default)))
    if not 1 <= value <= maximum:
        raise ValueError(f"Invalid limit: {name}")
    return value


MAX_TEXT = limit("MAX_TEXT", 100_000, 100_000)
MAX_PDF = limit("MAX_PDF", 5_000_000, 5_000_000)
MAX_PAGES = limit("MAX_PAGES", 20, 50)
MAX_IMAGES = limit("MAX_IMAGES", 30, 50)
MAX_ASSET_BYTES = limit("MAX_ASSET_BYTES", 4_000_000, 5_000_000)
MAX_PIXELS = limit("MAX_PIXELS", 1_500_000, 4_000_000)
TIMEOUT = limit("TIMEOUT", 25, 40)
