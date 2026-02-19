import { useAuth } from '../hooks/useAuth';
import InventoryForm from '../components/InventoryForm';

export default function RecordInventoryPage() {
  const { user, logout } = useAuth();

  return (
    <div className="min-h-screen bg-gray-50">
      <main className="max-w-4xl mx-auto px-4 py-6">
        <InventoryForm />
      </main>
    </div>
  );
}
