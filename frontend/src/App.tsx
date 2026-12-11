import { Route, Routes } from 'react-router-dom'
import { AppLayout } from './components/AppLayout'
import { DashboardPage } from './pages/DashboardPage'
import { PurchaseDetailPage } from './pages/PurchaseDetailPage'
import { PurchasesPage } from './pages/PurchasesPage'

export default function App() {
  return (
    <Routes>
      <Route element={<AppLayout />}>
        <Route path="/" element={<DashboardPage />} />
        <Route path="/compras" element={<PurchasesPage />} />
        <Route path="/compras/:id" element={<PurchaseDetailPage />} />
      </Route>
    </Routes>
  )
}
