import { useEffect, useState, useRef } from 'react';
import inventoryApi from '../api/inventoryApi';
import ScanCodeModal from './ScanCodeModal';
import { useScanResolver } from '../hooks/useScanResolver';

export default function DeliveryForm() {
  const [allItems, setAllItems] = useState([]);
  const [scannedItems, setScannedItems] = useState([]);
  const [currentItem, setCurrentItem] = useState(null);
  const [quantityReceived, setQuantityReceived] = useState('');
  const [deliverySource, setDeliverySource] = useState('');
  const [manualSearch, setManualSearch] = useState('');
  const [loading, setLoading] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [message, setMessage] = useState(null);
  const [scannerError, setScannerError] = useState(null);
  const [searchResults, setSearchResults] = useState([]);
  const [showResults, setShowResults] = useState(false);
  const [scanModalOpen, setScanModalOpen] = useState(false);
  const [showCandidates, setShowCandidates] = useState(false);
  const [showQuantitySuggestion, setShowQuantitySuggestion] = useState(false);
  const searchInputRef = useRef(null);

  const {
    resolveCode,
    clearResolver,
    isResolving,
    candidates: scanCandidates,
    suggestedQuantity,
    error: resolveError,
    setCandidates: setScanCandidates,
  } = useScanResolver(allItems);

  useEffect(() => {
    loadItems();
  }, []);

  const loadItems = async () => {
    setLoading(true);
    try {
      const response = await inventoryApi.getItems();
      setAllItems(response.data.data);
    } catch (error) {
      const status = error?.response?.status;
      const serverMessage = error?.response?.data?.message;
      setMessage({
        type: 'error',
        text: `Failed to load items${status ? ` (HTTP ${status})` : ''}${serverMessage ? `: ${serverMessage}` : ''}`,
      });
    } finally {
      setLoading(false);
    }
  };

  // Handle successful scan decode
  const handleScanDecoded = async (rawCode) => {
    setScanModalOpen(false);
    setScannerError(null);
    
    const result = await resolveCode(rawCode);
    
    if (result.item) {
      selectItem(result.item);
      if (result.quantity) {
        setShowQuantitySuggestion(true);
      }
    } else if (result.candidates && result.candidates.length > 0) {
      setShowCandidates(true);
      if (result.quantity) {
        setShowQuantitySuggestion(true);
      }
    } else {
      setScannerError('No matching items found for scanned code');
      setMessage({ type: 'error', text: 'No matching items found. Please use manual search.' });
      setTimeout(() => searchInputRef.current?.focus(), 100);
    }
  };

  // Handle scan failure
  const handleScanFailure = (error) => {
    setScanModalOpen(false);
    setMessage({ type: 'error', text: 'Unable to read code. Please use the search bar.' });
    setTimeout(() => {
      setMessage(null);
      searchInputRef.current?.focus();
    }, 2000);
  };

  // Select an item
  const selectItem = (item) => {
    setCurrentItem(item);
    setQuantityReceived('');
    setShowCandidates(false);
    clearResolver();
    setMessage({ type: 'success', text: `Found: ${item.name}` });
    setTimeout(() => setMessage(null), 2000);
  };

  // Apply suggested quantity
  const applyQuantitySuggestion = () => {
    if (suggestedQuantity) {
      setQuantityReceived(String(suggestedQuantity));
      setShowQuantitySuggestion(false);
      setMessage({ type: 'success', text: `Applied quantity: ${suggestedQuantity}` });
      setTimeout(() => setMessage(null), 1500);
    }
  };

  // Dismiss quantity suggestion
  const dismissQuantitySuggestion = () => {
    setShowQuantitySuggestion(false);
  };

  const handleManualSearchChange = (value) => {
    setManualSearch(value);

    const searchTerm = value.trim().toLowerCase();

    if (!searchTerm) {
      setSearchResults([]);
      setShowResults(false);
      return;
    }

    const matches = allItems
      .filter(
        (item) =>
          item.item_code.toLowerCase().includes(searchTerm) ||
          item.name.toLowerCase().includes(searchTerm)
      )
      .slice(0, 8);

    setSearchResults(matches);
    setShowResults(matches.length > 0);
  };

  const handleManualSearchSelect = (item) => {
    setManualSearch('');
    setSearchResults([]);
    setShowResults(false);
    selectItem(item);
  };

  const handleManualSearchSubmit = () => {
    if (searchResults.length > 0) {
      handleManualSearchSelect(searchResults[0]);
    } else if (manualSearch.trim()) {
      setMessage({ type: 'error', text: 'No matching items found' });
    }
  };

  const handleAddItem = () => {
    if (!currentItem || !quantityReceived) {
      setMessage({ type: 'error', text: 'Please enter quantity received' });
      return;
    }

    if (!deliverySource) {
      setMessage({ type: 'error', text: 'Please select a source' });
      return;
    }

    const sourceType = deliverySource === 'Petty Cash'
      ? 'petty_cash'
      : deliverySource === 'Donation'
        ? 'donation'
        : deliverySource === 'Replacement'
          ? 'replacement'
          : 'procurement';

    const existingIndex = scannedItems.findIndex((i) => i.atc_code === currentItem.atc_code);

    if (existingIndex >= 0) {
      const updated = [...scannedItems];
      updated[existingIndex] = {
        ...updated[existingIndex],
        quantity_received: parseFloat(quantityReceived),
        source_type: sourceType,
      };
      setScannedItems(updated);
    } else {
      setScannedItems([
        ...scannedItems,
        {
          atc_code: currentItem.atc_code,
          item_name: currentItem.name,
          item_code: currentItem.item_code,
          unit: currentItem.unit,
          quantity_received: parseFloat(quantityReceived),
          source_type: sourceType,
        },
      ]);
    }

    setCurrentItem(null);
    setQuantityReceived('');
    setDeliverySource('');
    setMessage({ type: 'success', text: 'Item added!' });
    setTimeout(() => setMessage(null), 1500);
  };

  const handleRemoveItem = (atcCode) => {
    setScannedItems(scannedItems.filter((i) => i.atc_code !== atcCode));
  };

  const handleSubmit = async (e) => {
    e.preventDefault();

    if (scannedItems.length === 0) {
      setMessage({ type: 'error', text: 'Please scan at least one item' });
      return;
    }

    setSubmitting(true);
    setMessage(null);

    try {
      const deliveryDate = new Date().toISOString().split('T')[0];

      for (const item of scannedItems) {
        const payload = {
          atc_code: item.atc_code,
          delivery_date: deliveryDate,
          quantity_received: item.quantity_received,
          delivery_reference_no: null,
          source_type: item.source_type,
          delivery_source: null,
          remarks: null,
        };

        await inventoryApi.createDelivery(payload);
      }

      setMessage({ type: 'success', text: 'Deliveries submitted successfully!' });

      setTimeout(() => {
        setScannedItems([]);
        setCurrentItem(null);
        setQuantityReceived('');
        setDeliverySource('');
        setMessage(null);
      }, 2000);
    } catch (error) {
      setMessage({
        type: 'error',
        text: error.response?.data?.message || 'Failed to submit deliveries',
      });
    } finally {
      setSubmitting(false);
    }
  };

  if (loading) {
    return (
      <div className="flex justify-center items-center h-64">
        <div className="text-center">
          <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-primary-600 mx-auto mb-4"></div>
          <p className="text-gray-600">Loading items...</p>
        </div>
      </div>
    );
  }

  return (
    <div className="pb-24">
      <div className="mb-6">
        <h2 className="text-2xl font-bold text-gray-900">Record Delivery</h2>
        <p className="text-gray-500 mt-1">Scan barcode or search manually, then enter quantity received</p>
      </div>

      {message && (
        <div
          className={`mb-4 p-4 rounded-lg ${
            message.type === 'success'
              ? 'bg-green-50 text-green-800 border border-green-200'
              : 'bg-red-50 text-red-800 border border-red-200'
          }`}
        >
          {message.text}
        </div>
      )}

      {/* Scan Code Modal */}
      <ScanCodeModal
        open={scanModalOpen}
        onClose={() => setScanModalOpen(false)}
        onDecoded={handleScanDecoded}
        onFailure={handleScanFailure}
      />

      {/* Scan Candidates Selection */}
      {showCandidates && scanCandidates.length > 0 && (
        <div className="fixed inset-0 z-40 bg-black bg-opacity-50 flex items-end sm:items-center justify-center p-4">
          <div className="bg-white rounded-t-2xl sm:rounded-2xl w-full max-w-md max-h-[80vh] overflow-hidden">
            <div className="p-4 border-b border-gray-200">
              <h3 className="text-lg font-semibold text-gray-900">Select Item</h3>
              <p className="text-sm text-gray-500">Multiple matches found. Please select:</p>
            </div>
            <div className="overflow-y-auto max-h-[60vh]">
              {scanCandidates.map((item) => (
                <button
                  key={item.id || item.atc_code}
                  type="button"
                  className="w-full text-left px-4 py-3 hover:bg-primary-50 border-b border-gray-100"
                  onClick={() => selectItem(item)}
                >
                  <p className="font-medium text-gray-900">{item.name || item.molecule}</p>
                  <p className="text-sm text-gray-500">Code: {item.item_code} • Unit: {item.unit}</p>
                </button>
              ))}
            </div>
            <div className="p-4 border-t border-gray-200">
              <button
                type="button"
                onClick={() => { setShowCandidates(false); clearResolver(); }}
                className="w-full py-2 text-gray-600 font-medium"
              >
                Cancel
              </button>
            </div>
          </div>
        </div>
      )}

      <div className="card mb-4">
        <h3 className="font-semibold text-gray-900 mb-3">Scan Item</h3>
        <button
          type="button"
          onClick={() => setScanModalOpen(true)}
          className="w-full btn-primary py-4 text-lg flex items-center justify-center gap-2"
          disabled={isResolving}
        >
          {isResolving ? (
            <>
              <div className="animate-spin rounded-full h-5 w-5 border-2 border-white border-t-transparent"></div>
              Resolving...
            </>
          ) : (
            <>
              <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
              </svg>
              Scan Code
            </>
          )}
        </button>

        {scannerError && <div className="mt-3 text-sm text-red-600">{scannerError}</div>}

        <div className="mt-4">
          <p className="text-sm text-gray-600 mb-2 text-center">OR</p>
          <div className="relative">
            <input
              ref={searchInputRef}
              type="text"
              className="input-field w-full"
              placeholder="Search by item name or code"
              value={manualSearch}
              onChange={(e) => handleManualSearchChange(e.target.value)}
              onFocus={() => setShowResults(searchResults.length > 0)}
              onKeyDown={(e) => {
                if (e.key === 'Enter') {
                  e.preventDefault();
                  handleManualSearchSubmit();
                }
              }}
            />
            {showResults && searchResults.length > 0 && (
              <div className="absolute z-20 mt-2 w-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-64 overflow-y-auto">
                {searchResults.map((item) => (
                  <button
                    key={item.atc_code}
                    type="button"
                    className="w-full text-left px-4 py-2 hover:bg-primary-50 focus:bg-primary-50 focus:outline-none"
                    onClick={() => handleManualSearchSelect(item)}
                  >
                    <p className="font-medium text-gray-900">{item.name}</p>
                    <p className="text-sm text-gray-500">Code: {item.item_code} • Unit: {item.unit}</p>
                  </button>
                ))}
              </div>
            )}
            {manualSearch && searchResults.length === 0 && (
              <div className="absolute z-10 mt-2 w-full bg-white border border-gray-200 rounded-lg shadow-sm px-4 py-3 text-sm text-gray-500">
                No items found. Try a different name or code.
              </div>
            )}
          </div>
        </div>
      </div>

      {currentItem && (
        <div className="card mb-4 bg-primary-50 border-2 border-primary-500">
          <div className="mb-3">
            <h3 className="font-bold text-gray-900 text-lg">{currentItem.name}</h3>
            <p className="text-sm text-gray-600">Code: {currentItem.item_code} | Unit: {currentItem.unit}</p>
          </div>

          {/* Quantity Suggestion Banner */}
          {showQuantitySuggestion && suggestedQuantity && (
            <div className="mb-3 p-3 bg-blue-50 border border-blue-200 rounded-lg flex items-center justify-between">
              <div>
                <p className="text-sm font-medium text-blue-800">Detected quantity: {suggestedQuantity}</p>
                <p className="text-xs text-blue-600">From scanned code</p>
              </div>
              <div className="flex gap-2">
                <button
                  type="button"
                  onClick={applyQuantitySuggestion}
                  className="px-3 py-1 bg-blue-600 text-white text-sm rounded-lg hover:bg-blue-700"
                >
                  Apply
                </button>
                <button
                  type="button"
                  onClick={dismissQuantitySuggestion}
                  className="px-3 py-1 bg-gray-200 text-gray-700 text-sm rounded-lg hover:bg-gray-300"
                >
                  Dismiss
                </button>
              </div>
            </div>
          )}

          <div className="space-y-3">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Quantity Received *</label>
              <input
                type="number"
                step="0.01"
                min="0"
                className="input-field text-lg"
                value={quantityReceived}
                onChange={(e) => setQuantityReceived(e.target.value)}
                placeholder="Enter quantity"
                autoFocus
              />
            </div>

            <div>
              <label className="block text-sm font-medium text-gray-700 mb-2">Physical Inventory Source *</label>
              <div className="grid grid-cols-1 gap-2">
                <label className="flex items-center gap-2 text-sm text-gray-700">
                  <input
                    type="radio"
                    name="delivery_source"
                    className="h-4 w-4"
                    checked={deliverySource === 'Procurement'}
                    onChange={() => setDeliverySource('Procurement')}
                  />
                  Procurement
                </label>
                <label className="flex items-center gap-2 text-sm text-gray-700">
                  <input
                    type="radio"
                    name="delivery_source"
                    className="h-4 w-4"
                    checked={deliverySource === 'Petty Cash'}
                    onChange={() => setDeliverySource('Petty Cash')}
                  />
                  Petty Cash
                </label>
                <label className="flex items-center gap-2 text-sm text-gray-700">
                  <input
                    type="radio"
                    name="delivery_source"
                    className="h-4 w-4"
                    checked={deliverySource === 'Donation'}
                    onChange={() => setDeliverySource('Donation')}
                  />
                  Donation
                </label>
                <label className="flex items-center gap-2 text-sm text-amber-700">
                  <input
                    type="radio"
                    name="delivery_source"
                    className="h-4 w-4 text-amber-600"
                    checked={deliverySource === 'Replacement'}
                    onChange={() => setDeliverySource('Replacement')}
                  />
                  Replacement Medicines
                </label>
              </div>
              {deliverySource === 'Replacement' && (
                <p className="text-xs text-amber-600 mt-1">
                  Replacement stock from supplier for items previously tagged "For Replacement".
                </p>
              )}
            </div>

            <button
              type="button"
              onClick={handleAddItem}
              className="w-full btn-primary py-3"
              disabled={!quantityReceived}
            >
              Add to List
            </button>
          </div>
        </div>
      )}

      {scannedItems.length > 0 && (
        <div className="mb-4">
          <h3 className="font-semibold text-gray-900 mb-3">Scanned Items ({scannedItems.length})</h3>
          <div className="space-y-2">
            {scannedItems.map((item) => (
              <div key={item.atc_code} className="card flex justify-between items-center">
                <div className="flex-1">
                  <h4 className="font-medium text-gray-900">{item.item_name}</h4>
                  <p className="text-sm text-gray-500">
                    Code: {item.item_code} | Qty: <span className="font-semibold">{item.quantity_received}</span> {item.unit}
                    {item.source_type === 'replacement' && (
                      <span className="text-amber-600 ml-2">• Replacement</span>
                    )}
                  </p>
                </div>
                <button
                  type="button"
                  onClick={() => handleRemoveItem(item.atc_code)}
                  className="text-red-600 hover:text-red-800 p-2"
                >
                  <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                  </svg>
                </button>
              </div>
            ))}
          </div>
        </div>
      )}

      {scannedItems.length > 0 && (
        <div className="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 p-4">
          <button onClick={handleSubmit} className="w-full btn-primary py-4 text-lg" disabled={submitting}>
            {submitting ? 'Submitting...' : `Submit ${scannedItems.length} Item(s)`}
          </button>
        </div>
      )}
    </div>
  );
}
