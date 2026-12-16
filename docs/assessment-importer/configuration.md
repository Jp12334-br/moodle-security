# Configuração

Defina `ASSESSMENT_TOKEN` em ambos os serviços. O Compose usa a URL interna `http://assessment-engine:8080` numa rede separada, compartilhada com o Moodle. Fora do Compose, configure `ASSESSMENT_ENGINE_URL` ou a opção administrativa **URL do motor de interpretação**. Configure HTTPS se o tráfego sair da rede privada. O motor não publica porta no host.

| Ambiente do motor | Padrão |
|---|---:|
| ASSESSMENT_MAX_TEXT | 100.000 caracteres |
| ASSESSMENT_MAX_PDF | 5.000.000 bytes |
| ASSESSMENT_MAX_PAGES | 20 |
| ASSESSMENT_MAX_IMAGES | 30 |
| ASSESSMENT_MAX_ASSET_BYTES | 4.000.000 bytes |
| ASSESSMENT_MAX_PIXELS | 1.500.000 |
| ASSESSMENT_TIMEOUT | 25 segundos para extração PDF |

O limite de envio efetivo também depende do PHP e do Moodle. O motor aceita no máximo dois processamentos simultâneos por instância. Consulte [provedores](llm-fallback.md) para as variáveis opcionais de IA.
