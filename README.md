# Atendimento ao estudante

Agenda e gestão de serviços ofertados ao estudante (fila, confirmação e acompanhamento).

Composer: `buriti/i-educar-atendimento-estudante-package`

## Para que serve

Organiza a oferta de atendimentos da rede (orientação, saúde escolar, assistência etc.): agendamento, confirmação (inclusive via app) e filas, com visão SME e escola.

## Desenho de funções

| Função | Entrega |
| --- | --- |
| Catálogo de serviços | Tipos de atendimento disponíveis na rede |
| Agenda e filas | Marcações, capacidade e ordenação de atendimento |
| Confirmação | Canal para responsável/estudante confirmar presença |
| Acompanhamento | Status e histórico do atendimento |
| Alertas cruzados | Ponte com busca ativa e outros módulos quando configurado |

## Quem usa

- Equipes de atendimento SME/escola
- Famílias (confirmação via app)
- Gestores da rede

## Integrações

- Núcleo (aluno/matrícula)
- Apps API
- Busca ativa

## Compatibilidade

| Produto | Versão |
| --- | --- |
| **i-Educar** | **2.12.x** |
| **i-Diário** | Portabilis i-Diário (API / SSO do núcleo) |
| Pacote | `0.2.1` |

Declarado em `composer.json` → `extra.ieducar` / `extra.idiario`.

## Documentação

| Documento | Uso |
| --- | --- |
| [`EPIC.md`](./EPIC.md) | Escopo de produto, aceite e critérios |
| [`ROADMAP.md`](./ROADMAP.md) | Fases e entregas |
| [`TODO.md`](./TODO.md) | Backlog operacional |
| [`REQUISITOS-TR.md`](./REQUISITOS-TR.md) | Rastreio de requisitos (planejamento) |

---

Licença: **GPL-2.0-or-later** · Organização [i-Educar](https://github.com/i-Educar)
