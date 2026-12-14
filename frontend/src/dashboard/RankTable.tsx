import { Button } from '../components/Button'
import { EmptyState } from '../components/EmptyState'
import { Skeleton } from '../components/Skeleton'
import { formatInteger } from '../lib/format'
import type { Pagination } from '../api/types'

type Column<T> = {
  key: string
  header: string
  align?: 'left' | 'right'
  render: (row: T) => string
}

type RankTableProps<T> = {
  title: string
  columns: Column<T>[]
  rows?: T[]
  rowKey: (row: T) => string
  pagination?: Pagination
  loading: boolean
  emptyTitle: string
  onPageChange: (page: number) => void
}

export function RankTable<T>({
  title,
  columns,
  rows,
  rowKey,
  pagination,
  loading,
  emptyTitle,
  onPageChange,
}: RankTableProps<T>) {
  return (
    <section className="rounded-app-card border border-app-border bg-app-surface">
      <div className="flex items-center justify-between border-b border-app-border px-4 py-3">
        <h2 className="text-sm font-semibold tracking-tight text-app-text">{title}</h2>
        {pagination && pagination.totalPages > 1 ? (
          <p className="text-xs text-app-muted">
            Página {formatInteger(pagination.page)} de {formatInteger(pagination.totalPages)}
          </p>
        ) : null}
      </div>
      {loading ? (
        <div className="space-y-2 p-4">
          <Skeleton className="h-8" />
          <Skeleton className="h-8" />
          <Skeleton className="h-8" />
        </div>
      ) : null}
      {!loading && rows && rows.length === 0 ? (
        <div className="p-4">
          <EmptyState title={emptyTitle} />
        </div>
      ) : null}
      {!loading && rows && rows.length > 0 ? (
        <div className="overflow-x-auto">
          <table className="w-full min-w-[32rem] border-collapse text-sm">
            <thead>
              <tr className="border-b border-app-border bg-app-bg text-left text-[11px] tracking-[0.06em] text-app-muted uppercase">
                {columns.map((column) => (
                  <th
                    key={column.key}
                    className={`px-4 py-2 font-medium ${column.align === 'right' ? 'text-right' : 'text-left'}`}
                  >
                    {column.header}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {rows.map((row) => (
                <tr key={rowKey(row)} className="border-b border-app-border last:border-0 transition-colors duration-150 hover:bg-app-bg">
                  {columns.map((column) => (
                    <td
                      key={column.key}
                      className={`px-4 py-2 text-app-text ${column.align === 'right' ? 'text-right tabular' : ''}`}
                    >
                      {column.render(row)}
                    </td>
                  ))}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ) : null}
      {pagination && pagination.totalPages > 1 ? (
        <div className="flex items-center justify-end gap-2 border-t border-app-border px-4 py-3">
          <Button
            disabled={pagination.page <= 1}
            onClick={() => onPageChange(pagination.page - 1)}
          >
            Anterior
          </Button>
          <Button
            disabled={pagination.page >= pagination.totalPages}
            onClick={() => onPageChange(pagination.page + 1)}
          >
            Próxima
          </Button>
        </div>
      ) : null}
    </section>
  )
}
