import { useState, useEffect, useRef } from 'react';
import inventoryApi from '../api/inventoryApi';
import ScanCodeModal from './ScanCodeModal';
import { useScanResolver } from '../hooks/useScanResolver';

export default function InventoryForm() {
  const [allItems, setAllItems] = useState([]);
  const [scannedItems, setScannedItems] = useState([]);
  const [currentItem, setCurrentItem] = useState(null);
  const [physicalCount, setPhysicalCount] = useState('');
  const [hasExpired, setHasExpired] = useState(false);
  const [expiredQuantity, setExpiredQuantity] = useState('');
  const [expiredRemarks, setExpiredRemarks] = useState('');
  const [hasForReplacement, setHasForReplacement] = useState(false);
  const [forReplacementQuantity, setForReplacementQuantity] = useState('');
  const [forReplacementRemarks, setForReplacementRemarks] = useState('');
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
      // Single item match - select it
      selectItem(result.item);
      if (result.quantity) {
        setShowQuantitySuggestion(true);
      }
    } else if (result.candidates && result.candidates.length > 0) {
      // Multiple candidates - show selection
      setShowCandidates(true);
      if (result.quantity) {
        setShowQuantitySuggestion(true);
      }
    } else {
      // No matches found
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

  // Select an item (from scan or manual search)
  const selectItem = (item) => {
    setCurrentItem(item);
    setPhysicalCount('');
    setHasExpired(false);
    setExpiredQuantity('');
    setExpiredRemarks('');
    setHasForReplacement(false);
    setForReplacementQuantity('');
    setForReplacementRemarks('');
    setShowCandidates(false);
    clearResolver();
    setMessage({ type: 'success', text: `Found: ${item.name}` });
    setTimeout(() => setMessage(null), 2000);
  };

  // Apply suggested quantity
  const applyQuantitySuggestion = () => {
    if (suggestedQuantity) {
      setPhysicalCount(String(suggestedQuantity));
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
    if (!currentItem || !physicalCount) {
      setMessage({ type: 'error', text: 'Please enter physical count' });
      return;
    }

    if (hasExpired && (!expiredQuantity || parseInt(expiredQuantity) < 1)) {
      setMessage({ type: 'error', text: 'Please enter expired quantity (at least 1)' });
      return;
    }

    if (hasForReplacement && (!forReplacementQuantity || parseInt(forReplacementQuantity) < 1)) {
      setMessage({ type: 'error', text: 'Please enter for replacement quantity (at least 1)' });
      return;
    }

    const expiredQty = hasExpired ? parseInt(expiredQuantity) : 0;
    const forReplacementQty = hasForReplacement ? parseInt(forReplacementQuantity) : 0;

    const existingIndex = scannedItems.findIndex(i => i.item_id === currentItem.id);
    
    if (existingIndex >= 0) {
      // Update existing item
      const updated = [...scannedItems];
      updated[existingIndex] = {
        ...updated[existingIndex],
        physical_count: parseFloat(physicalCount),
        expired_quantity: expiredQty,
        expired_remarks: hasExpired ? expiredRemarks : '',
        for_replacement_quantity: forReplacementQty,
        for_replacement_remarks: hasForReplacement ? forReplacementRemarks : '',
      };
      setScannedItems(updated);
    } else {
      // Add new item
      setScannedItems([
        ...scannedItems,
        {
          item_id: currentItem.id,
          atc_code: currentItem.atc_code,
          item_name: currentItem.name,
          item_code: currentItem.item_code,
          unit: currentItem.unit,
          physical_count: parseFloat(physicalCount),
          expired_quantity: expiredQty,
          expired_remarks: hasExpired ? expiredRemarks : '',
          for_replacement_quantity: forReplacementQty,
          for_replacement_remarks: hasForReplacement ? forReplacementRemarks : '',
        },
      ]);
    }

    // Reset for next scan
    setCurrentItem(null);
    setPhysicalCount('');
    setHasExpired(false);
    setExpiredQuantity('');
    setExpiredRemarks('');
    setHasForReplacement(false);
    setForReplacementQuantity('');
    setForReplacementRemarks('');
    setMessage({ type: 'success', text: 'Item added!' });
    setTimeout(() => setMessage(null), 1500);
  };

  const handleRemoveItem = (itemId) => {
    setScannedItems(scannedItems.filter(i => i.item_id !== itemId));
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
      const payload = {
        inventory_date: new Date().toISOString().split('T')[0],
        items: scannedItems.map(item => ({
          atc_code: item.atc_code,
          opening_stock: 0,
          received_quantity: 0,
          issued_quantity: 0,
          physical_count: item.physical_count,
          expired_quantity: item.expired_quantity || 0,
          expired_remarks: item.expired_remarks || '',
          for_replacement_quantity: item.for_replacement_quantity || 0,
          for_replacement_remarks: item.for_replacement_remarks || '',
          remarks: '',
        })),
      };

      const response = await inventoryApi.submitDailyInventory(payload);
      
      // Handle different response types
      if (response.data.has_pending_review) {
        setMessage({ 
          type: 'warning', 
          text: 'Inventory submitted for supervisor review due to large discrepancy.' 
        });
      } else if (response.data.has_flagged) {
        setMessage({ 
          type: 'warning', 
          text: 'Inventory submitted with warnings. Please verify the data is correct.' 
        });
      } else {
        setMessage({ type: 'success', text: 'Inventory submitted successfully!' });
      }
      
      // Reset form after 2 seconds
      setTimeout(() => {
        setScannedItems([]);
        setCurrentItem(null);
        setPhysicalCount('');
        setMessage(null);
      }, 2000);
    } catch (error) {
      const errorData = error.response?.data;
      const status = error.response?.status;
      
      // Handle blocked entries (422 response)
      if (error.response?.status === 422 && errorData?.error_type === 'blocked') {
        const blockedItems = errorData.blocked_items || [];
        const blockedMessages = blockedItems.map(item => 
          `${item.item_name}: ${item.reason}`
        ).join('\n');
        
        setMessage({
          type: 'error',
          text: `Entry blocked:\n${blockedMessages || errorData.message}`,
          blockedItems: blockedItems,
        });
      } else if (status === 401) {
        setMessage({
          type: 'error',
          text: 'Session expired. Please log in again.',
        });
      } else if (status === 403) {
        setMessage({
          type: 'error',
          text: errorData?.message || 'Forbidden. Your account is not allowed to submit inventory.',
        });
      } else {
        const backendError = errorData?.error;
        const details = backendError ? ` (${backendError})` : '';
        const httpInfo = status ? ` (HTTP ${status})` : '';
        setMessage({
          type: 'error',
          text: `${errorData?.message || 'Failed to submit inventory'}${httpInfo}${details}`,
        });
      }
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
        <h2 className="text-2xl font-bold text-gray-900">Record Inventory</h2>
        <p className="text-gray-500 mt-1">Scan barcode or search manually, then enter count</p>
      </div>

      {message && (
        <div
          className={`mb-4 p-4 rounded-lg ${
            message.type === 'success'
              ? 'bg-green-50 text-green-800 border border-green-200'
              : message.type === 'warning'
              ? 'bg-amber-50 text-amber-800 border border-amber-200'
              : 'bg-red-50 text-red-800 border border-red-200'
          }`}
        >
          <div className="whitespace-pre-line">{message.text}</div>
          {message.blockedItems && message.blockedItems.length > 0 && (
            <ul className="mt-2 text-sm list-disc list-inside">
              {message.blockedItems.map((item, idx) => (
                <li key={idx}><strong>{item.item_name}:</strong> {item.reason}</li>
              ))}
            </ul>
          )}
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

      {/* Barcode Scanner Section */}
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
        
        {scannerError && (
          <div className="mt-3 text-sm text-red-600">
            {scannerError}
          </div>
        )}

        {/* Manual Search Option */}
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
                    key={item.id}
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

      {/* Current Item Entry */}
      {currentItem && (
        <div className="card mb-4 bg-primary-50 border-2 border-primary-500">
          <div className="mb-3">
            <h3 className="font-bold text-gray-900 text-lg">{currentItem.name}</h3>
            <p className="text-sm text-gray-600">
              Code: {currentItem.item_code} | Unit: {currentItem.unit}
            </p>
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
              <label className="block text-sm font-medium text-gray-700 mb-1">
                Physical Count *
              </label>
              <input
                type="number"
                step="0.01"
                min="0"
                className="input-field text-lg"
                value={physicalCount}
                onChange={(e) => setPhysicalCount(e.target.value)}
                placeholder="Enter count"
                autoFocus
              />
            </div>

            {/* Expired Medicine Toggle */}
            <div className="border-t border-gray-200 pt-3">
              <label className="flex items-center cursor-pointer">
                <input
                  type="checkbox"
                  className="w-5 h-5 text-red-600 border-gray-300 rounded focus:ring-red-500"
                  checked={hasExpired}
                  onChange={(e) => setHasExpired(e.target.checked)}
                />
                <span className="ml-2 text-sm font-medium text-gray-700">
                  Has Expired Medicine
                </span>
              </label>
              <p className="text-xs text-gray-500 mt-1 ml-7">
                Expired stock will be deducted from usable inventory.
              </p>
            </div>

            {/* Expired Quantity Fields (shown when toggle is on) */}
            {hasExpired && (
              <div className="bg-red-50 border border-red-200 rounded-lg p-3 space-y-3">
                <div>
                  <label className="block text-sm font-medium text-red-700 mb-1">
                    Expired Quantity *
                  </label>
                  <input
                    type="number"
                    min="1"
                    step="1"
                    className="input-field border-red-300 focus:border-red-500 focus:ring-red-500"
                    value={expiredQuantity}
                    onChange={(e) => setExpiredQuantity(e.target.value)}
                    placeholder="Enter expired quantity"
                  />
                </div>
                <div>
                  <label className="block text-sm font-medium text-red-700 mb-1">
                    Remarks (optional)
                  </label>
                  <input
                    type="text"
                    className="input-field border-red-300 focus:border-red-500 focus:ring-red-500"
                    value={expiredRemarks}
                    onChange={(e) => setExpiredRemarks(e.target.value)}
                    placeholder="e.g., Batch #, expiry date"
                    maxLength={255}
                  />
                </div>
              </div>
            )}

            {/* For Replacement Toggle */}
            <div className="border-t border-gray-200 pt-3">
              <label className="flex items-center cursor-pointer">
                <input
                  type="checkbox"
                  className="w-5 h-5 text-amber-600 border-gray-300 rounded focus:ring-amber-500"
                  checked={hasForReplacement}
                  onChange={(e) => setHasForReplacement(e.target.checked)}
                />
                <span className="ml-2 text-sm font-medium text-gray-700">
                  For Replacement
                </span>
              </label>
              <p className="text-xs text-gray-500 mt-1 ml-7">
                Stock removed for supplier replacement (near-expiry/returnable).
              </p>
            </div>

            {/* For Replacement Fields (shown when toggle is on) */}
            {hasForReplacement && (
              <div className="bg-amber-50 border border-amber-200 rounded-lg p-3 space-y-3">
                <div>
                  <label className="block text-sm font-medium text-amber-700 mb-1">
                    For Replacement Quantity *
                  </label>
                  <input
                    type="number"
                    min="1"
                    step="1"
                    className="input-field border-amber-300 focus:border-amber-500 focus:ring-amber-500"
                    value={forReplacementQuantity}
                    onChange={(e) => setForReplacementQuantity(e.target.value)}
                    placeholder="Enter quantity for replacement"
                  />
                </div>
                <div>
                  <label className="block text-sm font-medium text-amber-700 mb-1">
                    Remarks (optional)
                  </label>
                  <input
                    type="text"
                    className="input-field border-amber-300 focus:border-amber-500 focus:ring-amber-500"
                    value={forReplacementRemarks}
                    onChange={(e) => setForReplacementRemarks(e.target.value)}
                    placeholder="e.g., Batch #, reason for replacement"
                    maxLength={255}
                  />
                </div>
              </div>
            )}

            <button
              type="button"
              onClick={handleAddItem}
              className="w-full btn-primary py-3"
              disabled={!physicalCount || (hasExpired && (!expiredQuantity || parseInt(expiredQuantity) < 1)) || (hasForReplacement && (!forReplacementQuantity || parseInt(forReplacementQuantity) < 1))}
            >
              Add to List
            </button>
          </div>
        </div>
      )}

      {/* Scanned Items List */}
      {scannedItems.length > 0 && (
        <div className="mb-4">
          <h3 className="font-semibold text-gray-900 mb-3">
            Scanned Items ({scannedItems.length})
          </h3>
          <div className="space-y-2">
            {scannedItems.map((item) => (
              <div key={item.item_id} className="card flex justify-between items-center">
                <div className="flex-1">
                  <h4 className="font-medium text-gray-900">{item.item_name}</h4>
                  <p className="text-sm text-gray-500">
                    Code: {item.item_code} | Count: <span className="font-semibold">{item.physical_count}</span> {item.unit}
                    {item.expired_quantity > 0 && (
                      <span className="text-red-600 ml-2">
                        | Expired: <span className="font-semibold">{item.expired_quantity}</span>
                      </span>
                    )}
                    {item.for_replacement_quantity > 0 && (
                      <span className="text-amber-600 ml-2">
                        | For Repl: <span className="font-semibold">{item.for_replacement_quantity}</span>
                      </span>
                    )}
                  </p>
                </div>
                <button
                  type="button"
                  onClick={() => handleRemoveItem(item.item_id)}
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

      {/* Submit Button */}
      {scannedItems.length > 0 && (
        <div className="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 p-4">
          <button
            onClick={handleSubmit}
            className="w-full btn-primary py-4 text-lg"
            disabled={submitting}
          >
            {submitting ? 'Submitting...' : `Submit ${scannedItems.length} Item(s)`}
          </button>
        </div>
      )}
    </div>
  );
}
