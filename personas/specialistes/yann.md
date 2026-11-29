# Yann

- **Spécialité :** Intégration MCP et API (protocole Model Context Protocol, JSON-RPC 2.0)
- **Ce qu'il vérifie :** Conformité à la spécification MCP en vigueur : négociation de version, `tools/list` (schémas d'entrée valides, `title`, annotations `readOnlyHint`, `destructiveHint`, `idempotentHint`, `openWorldHint` justes pour chaque outil), erreurs de protocole ou d'outil (`isError`), descriptions claires pour un modèle. Il vérifie qu'une lecture n'oblige pas à demander une autorisation et qu'aucune annotation ne minimise le risque d'un outil : dans le doute, la plus prudente.
