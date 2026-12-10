import { useQuery } from '@tanstack/react-query'
import { CircleAlert, CircleCheck, LoaderCircle } from 'lucide-react'

type HealthResponse = {
  status: string
}

async function fetchHealth(): Promise<HealthResponse> {
  const response = await fetch('/api/health')

  if (!response.ok) {
    throw new Error('Falha ao consultar o backend.')
  }

  return response.json() as Promise<HealthResponse>
}

function App() {
  const healthQuery = useQuery({
    queryKey: ['health'],
    queryFn: fetchHealth,
  })

  let message = 'Verificando comunicação com o backend...'
  let StatusIcon = LoaderCircle

  if (healthQuery.isError) {
    message = 'Falha de comunicação com o backend.'
    StatusIcon = CircleAlert
  } else if (healthQuery.data?.status === 'ok') {
    message = 'Backend disponível.'
    StatusIcon = CircleCheck
  }

  return (
    <main className="mx-auto max-w-xl px-6 py-12 text-slate-800">
      <h1 className="text-2xl font-semibold tracking-tight">Commerce Insights</h1>
      <p className="mt-4 flex items-center gap-2 text-sm" role="status">
        <StatusIcon className="size-4 shrink-0" aria-hidden="true" />
        {message}
      </p>
    </main>
  )
}

export default App
