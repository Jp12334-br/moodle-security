FROM python:3.12-slim-bookworm
ENV PYTHONDONTWRITEBYTECODE=1 PYTHONUNBUFFERED=1
WORKDIR /srv/assessment
COPY pyproject.toml LICENSE THIRD_PARTY.md ./
COPY app ./app
RUN pip install --no-cache-dir . && useradd --no-create-home --uid 10001 assessment
USER 10001
EXPOSE 8080
HEALTHCHECK --interval=15s --timeout=3s CMD ["python", "-c", "import urllib.request; urllib.request.urlopen('http://127.0.0.1:8080/health',timeout=2).close()"]
CMD ["uvicorn", "app.main:app", "--host", "0.0.0.0", "--port", "8080", "--no-access-log", "--log-level", "critical", "--limit-concurrency", "12"]
