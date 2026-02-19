import { useState, useEffect } from 'react';
import inventoryApi from '../api/inventoryApi';

export default function TodayInventoryList() {
  const [logs, setLogs] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [counts, setCounts] = useState({ inventory: 0, delivery: 0 });

  useEffect(() => {
    loadTodayLog();
  }, []);

  const loadTodayLog = async () => {
    setLoading(true);
    setError(null);
    try {
      const response = await inventoryApi.getTodayLog();
      setLogs(response.data.data);
      setCounts({
        inventory: response.data.inventory_count || 0,
        delivery: response.data.delivery_count || 0,
      });
    } catch (err) {
      setError('Failed to load today\'s log');
    } finally {
      setLoading(false);
    }
  };

  const formatTime = (timestamp) => {
    if (!timestamp) return '';
    const date = new Date(timestamp);
    return date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
  };

  if (loading) {
    return (
      <div className="flex justify-center items-center h-64">
        <div className="text-center">
          <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-primary-600 mx-auto mb-4"></div>
          <p className="text-gray-600">Loading log...</p>
        </div>
      </div>
    );
  }

  if (error) {
    return (
      <div className="card bg-red-50 border border-red-200">
        <p className="text-red-800">{error}</p>
        <button onClick={loadTodayLog} className="btn-primary mt-4">
          Retry
        </button>
      </div>
    );
  }

  if (logs.length === 0) {
    return (
      <div className="card text-center py-12">
        <div className="text-6xl mb-4">📋</div>
        <h3 className="text-xl font-semibold text-gray-700 mb-2">No Log Entries</h3>
        <p className="text-gray-500">No inventory or delivery records for today yet.</p>
      </div>
    );
  }

  // Filter recent deliveries (last 5)
  const recentDeliveries = logs.filter(log => log.type === 'delivery').slice(0, 5);

  return (
    <div>
      <div className="mb-6">
        <h2 className="text-2xl font-bold text-gray-900">Today's Log</h2>
        <p className="text-gray-500 mt-1">
          {counts.inventory} inventory · {counts.delivery} deliveries
        </p>
      </div>

      {/* Recent Deliveries Section */}
      {recentDeliveries.length > 0 && (
        <div className="mb-6">
          <h3 className="text-lg font-semibold text-gray-900 mb-3 flex items-center gap-2">
            <svg className="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
            </svg>
            Recent Deliveries
          </h3>
          <div className="bg-green-50 border border-green-200 rounded-lg overflow-hidden">
            <div className="divide-y divide-green-200">
              {recentDeliveries.map((delivery) => (
                <div key={`delivery-summary-${delivery.id}`} className="px-4 py-3 flex justify-between items-center">
                  <div className="flex-1">
                    <p className="font-medium text-gray-900">{delivery.medicine_name}</p>
                    <p className="text-sm text-gray-500">
                      {delivery.atc_code} · {formatTime(delivery.timestamp)}
                    </p>
                  </div>
                  <div className="text-right">
                    <span className="text-lg font-bold text-green-700">
                      +{delivery.details.quantity_received}
                    </span>
                    <p className="text-xs text-gray-500 capitalize">{delivery.details.source_type}</p>
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>
      )}

      <h3 className="text-lg font-semibold text-gray-900 mb-3">All Activity</h3>
      <div className="space-y-4">
        {logs.map((log) => (
          <div key={`${log.type}-${log.id}`} className="card">
            <div className="flex justify-between items-start mb-3">
              <div>
                <h3 className="font-semibold text-gray-900">{log.medicine_name}</h3>
                <p className="text-sm text-gray-500">
                  Code: {log.atc_code} | Unit: {log.unit}
                </p>
              </div>
              <div className="text-right">
                <span className={`px-3 py-1 text-xs font-medium rounded-full ${
                  log.type === 'inventory'
                    ? 'bg-blue-100 text-blue-800'
                    : 'bg-green-100 text-green-800'
                }`}>
                  {log.type === 'inventory' ? 'Inventory' : 'Delivery'}
                </span>
                <p className="text-xs text-gray-400 mt-1">{formatTime(log.timestamp)}</p>
              </div>
            </div>

            {log.type === 'inventory' ? (
              <div className="grid grid-cols-2 gap-4 text-sm">
                <div>
                  <span className="text-gray-500">Opening:</span>
                  <span className="ml-2 font-semibold">{log.details.opening_stock}</span>
                </div>
                <div>
                  <span className="text-gray-500">Received:</span>
                  <span className="ml-2 font-semibold text-green-600">
                    +{log.details.received_quantity}
                  </span>
                </div>
                <div>
                  <span className="text-gray-500">Issued:</span>
                  <span className="ml-2 font-semibold text-red-600">
                    -{log.details.issued_quantity}
                  </span>
                </div>
                {log.details.physical_count !== null && (
                  <div>
                    <span className="text-gray-500">Physical:</span>
                    <span className="ml-2 font-semibold">{log.details.physical_count}</span>
                  </div>
                )}
              </div>
            ) : (
              <div className="grid grid-cols-2 gap-4 text-sm">
                <div>
                  <span className="text-gray-500">Qty Received:</span>
                  <span className="ml-2 font-semibold text-green-600">
                    +{log.details.quantity_received}
                  </span>
                </div>
                <div>
                  <span className="text-gray-500">Source:</span>
                  <span className="ml-2 font-semibold capitalize">{log.details.source_type}</span>
                </div>
                {log.details.supplier && (
                  <div>
                    <span className="text-gray-500">Supplier:</span>
                    <span className="ml-2 font-semibold">{log.details.supplier}</span>
                  </div>
                )}
                {log.details.batch_number && (
                  <div>
                    <span className="text-gray-500">Batch:</span>
                    <span className="ml-2 font-semibold">{log.details.batch_number}</span>
                  </div>
                )}
              </div>
            )}

            <div className="mt-3 pt-3 border-t border-gray-200 flex justify-between text-xs text-gray-500">
              <span>By: {log.submitted_by}</span>
            </div>

            {log.remarks && (
              <div className="mt-2">
                <p className="text-sm text-gray-600">
                  <span className="font-medium">Remarks:</span> {log.remarks}
                </p>
              </div>
            )}
          </div>
        ))}
      </div>
    </div>
  );
}
