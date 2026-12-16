# Processamento

```mermaid
flowchart TD
    S[Texto ou PDF] --> E[Extração e layout]
    E --> L[Catálogo e léxico]
    L --> P[Questões, alternativas e contexto]
    P --> C[Referências, notas e gabaritos]
    C --> V[Validação e avisos]
    V --> F{Há fragmentos ambíguos e autorização?}
    F -->|Sim| A[Sugestões vinculadas à origem]
    F -->|Não| N[Modelo consolidado]
    A --> N
    N --> R[Prévia e revisão no Moodle]
    R --> I[XML e importação]
```

O parser acumula questões e alternativas em ordem. Depois aplica referências globais e locais com precedência das específicas. Contradições deixam o primeiro valor explícito utilizável e produzem aviso de conflito. A ausência de pontuação dá zero, e as alternativas objetivas sem gabarito ficam provisoriamente corretas no modelo. O formulário exige gabarito válido antes de exportar ou importar. A falta de dados por si só não é candidata à IA.
