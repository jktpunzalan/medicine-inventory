import { Link, useLocation } from 'react-router-dom';
import { useAuth } from '../hooks/useAuth';

export default function Layout({ children }) {
  const { user, logout } = useAuth();
  const location = useLocation();

  return (
    <div className="min-h-screen bg-gray-50">
      <header className="bg-white shadow-sm sticky top-0 z-20">
        <div className="max-w-4xl mx-auto px-4 py-4">
          <div className="flex justify-between items-center">
            <div>
              <h1 className="text-xl font-bold text-gray-900">Medicine Inventory</h1>
              <p className="text-sm text-gray-500">{user?.name}</p>
            </div>
            {user ? (
              <button onClick={logout} className="btn-secondary text-sm">
                Logout
              </button>
            ) : (
              <Link to="/login" className="btn-secondary text-sm">
                Login
              </Link>
            )}
          </div>
        </div>
      </header>

      <nav className="bg-white border-b border-gray-200 sticky top-16 z-10">
        <div className="max-w-4xl mx-auto px-4">
          <div className="flex space-x-4">
            <Link
              to="/inventory"
              className={`py-3 px-4 font-medium text-sm border-b-2 transition-colors ${
                location.pathname === '/inventory'
                  ? 'border-primary-600 text-primary-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700'
              }`}
            >
              Today's Log
            </Link>
            <Link
              to="/record"
              className={`py-3 px-4 font-medium text-sm border-b-2 transition-colors ${
                location.pathname === '/record'
                  ? 'border-primary-600 text-primary-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700'
              }`}
            >
              Record Inventory
            </Link>
            <Link
              to="/deliveries"
              className={`py-3 px-4 font-medium text-sm border-b-2 transition-colors ${
                location.pathname === '/deliveries'
                  ? 'border-primary-600 text-primary-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700'
              }`}
            >
              Deliveries
            </Link>
            <Link
              to="/monthly-consumption"
              className={`py-3 px-4 font-medium text-sm border-b-2 transition-colors ${
                location.pathname === '/monthly-consumption'
                  ? 'border-primary-600 text-primary-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700'
              }`}
            >
              Monthly Consumption
            </Link>
          </div>
        </div>
      </nav>

      {/* Main Content */}
      <main className="max-w-4xl mx-auto px-4 py-6">{children}</main>
    </div>
  );
}
