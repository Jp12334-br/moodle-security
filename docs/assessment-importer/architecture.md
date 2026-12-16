# Arquitetura

```mermaid
flowchart LR
    T[Professor] --> M[Moodle Forms e File API]
    M -->|JSON autenticado| E[Assessment Engine]
    E -->|PDF em subprocesso| P[PDFPlumber e PDFium]
    E -.->|Trechos autorizados| A[Ollama ou API compatível]
    E -->|Blocos e avisos| R[Rascunho do professor]
    R -->|Aprovação| X[XML do Moodle]
    X --> Q[Banco de questões]
    X --> O[Questionário oculto opcional]
```

O FastAPI e o Pydantic delimitam o contrato. PDFPlumber extrai texto, fontes e coordenadas. PDFium renderiza recortes e Pillow converte as imagens. O motor não tem banco de dados ou fila. O Moodle controla permissões, revisão, imagens, importação e questionários. O XML exportado é o mesmo usado para a importação. O plugin não depende das extensões SEB ou de proctoring.
