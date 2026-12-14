import { Route, Routes } from 'react-router-dom'
import { AuthProvider } from './auth/AuthProvider'
import { ProtectedRoute } from './auth/ProtectedRoute'
import { AppLayout } from './components/AppLayout'
import { DashboardPage } from './pages/DashboardPage'
import { LoginPage } from './pages/LoginPage'
import { PurchaseDetailPage } from './pages/PurchaseDetailPage'
import { PurchasesPage } from './pages/PurchasesPage'

export default function App() {
  return (
    <AuthProvider>
      <Routes>
        <Route path="/login" element={<LoginPage />} />
        <Route element={<ProtectedRoute />}>
          <Route element={<AppLayout />}>
            <Route path="/" element={<DashboardPage />} />
            <Route path="/compras" element={<PurchasesPage />} />
            <Route path="/compras/:id" element={<PurchaseDetailPage />} />
          </Route>
        </Route>
      </Routes>
    </AuthProvider>
  )
}
