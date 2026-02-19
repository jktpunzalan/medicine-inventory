import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import { AuthProvider, useAuth } from './hooks/useAuth.jsx';
import TodayInventoryPage from './pages/TodayInventoryPage';
import RecordInventoryPage from './pages/RecordInventoryPage';
import DeliveriesPage from './pages/DeliveriesPage';
import MonthlyConsumptionPage from './pages/MonthlyConsumptionPage';
import LoginPage from './pages/LoginPage';
import Layout from './components/Layout';

function AuthStatusBanner() {
  const { user, loading } = useAuth();

  if (loading) {
    return null;
  }

  if (user) {
    return null;
  }

  return (
    <div className="bg-amber-50 border-b border-amber-200 text-amber-900 px-4 py-2 text-sm">
      You are not signed in. Please sign in to record inventory and deliveries.
    </div>
  );
}

function ProtectedRoute({ children }) {
  const { user, loading } = useAuth();

  if (loading) {
    return null;
  }

  if (!user) {
    return <Navigate to="/login" replace />;
  }

  return children;
}

// App Routes Component
function AppRoutes() {
  return (
    <Routes>
      <Route path="/login" element={<LoginPage />} />
      <Route
        path="/inventory"
        element={
          <ProtectedRoute>
            <Layout>
              <TodayInventoryPage />
            </Layout>
          </ProtectedRoute>
        }
      />
      <Route
        path="/record"
        element={
          <ProtectedRoute>
            <Layout>
              <RecordInventoryPage />
            </Layout>
          </ProtectedRoute>
        }
      />
      <Route
        path="/deliveries"
        element={
          <ProtectedRoute>
            <Layout>
              <DeliveriesPage />
            </Layout>
          </ProtectedRoute>
        }
      />
      <Route
        path="/monthly-consumption"
        element={
          <ProtectedRoute>
            <Layout>
              <MonthlyConsumptionPage />
            </Layout>
          </ProtectedRoute>
        }
      />
      <Route path="/" element={<Navigate to="/record" replace />} />
      <Route path="*" element={<Navigate to="/record" replace />} />
    </Routes>
  );
}

// Main App Component
function App() {
  return (
    <BrowserRouter>
      <AuthProvider>
        <AuthStatusBanner />
        <AppRoutes />
      </AuthProvider>
    </BrowserRouter>
  );
}

export default App;
