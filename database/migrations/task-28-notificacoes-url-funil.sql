-- TASK-28 — normaliza o destino das notificações de menção.
-- Menções devem abrir o card como modal sobre o funil, e não a página isolada
-- do detalhe do negócio. Idempotente: só altera URLs antigas do detalhe.

UPDATE notificacoes
SET url = CONCAT(
    SUBSTRING_INDEX(url, '/funil/negocios/', 1),
    '/funil?negocio=',
    negocio_id,
    '&aba=historico'
)
WHERE tipo = 'mencao'
  AND url LIKE '%/funil/negocios/%';
