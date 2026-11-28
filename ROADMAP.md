# ROADMAP — Atendimento ao Estudante

> Pacote: `buriti/i-educar-atendimento-estudante-package` · TR **5.9** · Prioridade **P0** · Nota **D**  
> Alinhado a `packages/buriti/docs/laguna/DOC-EXECUTIVO-PE-77-2026-LAGUNA-IEDUCAR.md`

## Visão

Agenda de serviços ao estudante, confirmação via app e gestão de filas de atendimento.

## Fases

### F0 · Serviços

Tipos exigidos no TR Laguna.

### F1 · Agenda

Slots, marcação, status.

### F2 · Fila

Painel de chamada e espera.

### F3 · App

Confirmação/cancelamento via i-educar-apps-api-package.

### F4 · PoC

Fluxo ponta a ponta.

## Cobertura 100% dos requisitos (TR)

Fonte: [`REQUISITOS-TR.md`](./REQUISITOS-TR.md) — **25 itens**.

Cada lote deve sair da PoC como **atende** ou entrar no plano de 30 dias.

### Lote R1 — itens 5.9.1 … 5.9.16 (15)

- `5.9.1`, `5.9.2`, `5.9.3`, `5.9.4`, `5.9.5`, `5.9.6`, `5.9.7`, `5.9.8`, `5.9.9`, `5.9.10`, `5.9.12`, `5.9.13`, `5.9.14`, `5.9.15`, `5.9.16`

- [ ] Implementar / validar / evidenciar na matriz PoC

### Lote R2 — itens 5.9.17 … 5.9.26 (10)

- `5.9.17`, `5.9.18`, `5.9.19`, `5.9.20`, `5.9.21`, `5.9.22`, `5.9.23`, `5.9.24`, `5.9.25`, `5.9.26`

- [ ] Implementar / validar / evidenciar na matriz PoC

### Gate 100%

- [ ] Todos os lotes R* com status atende ou gap≤30dias
- [ ] Soma atende ≥ 85% na demonstração

## Conformidade Laravel / pacote i-Educar 2.12

Antes da fase de código:

1. Criar `composer.json` com `php >=8.3`, `illuminate/support`, provider em `extra.laravel`, `compatible: ["2.12"]`.
2. Scaffold: `src/Providers`, `Http/Controllers`, `Services`, `Support`, `database/migrations`, `routes/web.php`, views Blade.
3. Schema `atendimento_estudante` (ou estratégia documentada); FKs lógicas para núcleo (`ref_cod_aluno`, `ref_cod_escola`, etc.).
4. Menu/processos em migration própria; respeitar multi-tenant.
5. Não acoplar UI mobile; dados para lojas só via ``buriti/i-educar-apps-api-package``.
6. Seguir `packages/buriti/PADRAO-PACOTE-2.12.md`.

## Dependências

- Cadastro mestre de aluno/escola/turma no i-Educar (SGE).
- Matriz item a item OCR do Anexo I antes de cravar %.
- Alinhamento com `i-educar-apps-api-package` (APIs 5.13/5.14; UI/lojas em equipe externa) e exports (4.x) quando o módulo expõe dados ao cidadão/SME.

## Riscos

- Valor global do edital incompatível com greenfield total — reuso e MVP demonstrável são obrigatórios.
- PDF escaneado: numerações OCR podem exigir reconciliação manual.
- PoC só conta o que estiver operacional no dia.

## Definição de pronto da fase PoC

Checklist do `TODO.md` marcado para a fatia MVP + roteiro de demonstração ensaiado.
