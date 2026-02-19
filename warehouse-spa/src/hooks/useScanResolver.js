import { useState, useCallback } from 'react';
import inventoryApi from '../api/inventoryApi';
import { parseScannedCode, hasUsableIdentifiers } from '../utils/scanParser';

/**
 * Hook for resolving scanned codes to items
 * Handles the full flow: parse -> lookup -> search -> select
 */
export function useScanResolver(allItems = []) {
  const [isResolving, setIsResolving] = useState(false);
  const [candidates, setCandidates] = useState([]);
  const [suggestedQuantity, setSuggestedQuantity] = useState(null);
  const [error, setError] = useState(null);

  /**
   * Resolve a scanned code to item(s)
   * @param {string} rawCode - The raw scanned code
   * @returns {Promise<{ item: object|null, candidates: array, quantity: number|null }>}
   */
  const resolveCode = useCallback(async (rawCode) => {
    setIsResolving(true);
    setError(null);
    setCandidates([]);
    setSuggestedQuantity(null);

    try {
      const parsed = parseScannedCode(rawCode);
      const { candidates: parsedCandidates, normalized_search_terms } = parsed;

      // Store suggested quantity if found
      if (parsedCandidates.qty_in_box) {
        setSuggestedQuantity(parsedCandidates.qty_in_box);
      }

      // 1. Try exact lookup by atc_code
      if (parsedCandidates.atc_code) {
        try {
          const response = await inventoryApi.lookupItem({ atc_code: parsedCandidates.atc_code });
          if (response.data?.success && response.data?.data) {
            setIsResolving(false);
            return {
              item: response.data.data,
              candidates: [],
              quantity: parsedCandidates.qty_in_box,
            };
          }
        } catch {
          // Continue to next lookup method
        }
      }

      // 2. Try exact lookup by item_code
      if (parsedCandidates.item_code) {
        try {
          const response = await inventoryApi.lookupItem({ item_code: parsedCandidates.item_code });
          if (response.data?.success && response.data?.data) {
            setIsResolving(false);
            return {
              item: response.data.data,
              candidates: [],
              quantity: parsedCandidates.qty_in_box,
            };
          }
        } catch {
          // Continue to search
        }
      }

      // 3. Try local match by item_code (in case API is slow)
      if (parsedCandidates.item_code && allItems.length > 0) {
        const localMatch = allItems.find(
          item => item.item_code?.toUpperCase() === parsedCandidates.item_code.toUpperCase()
        );
        if (localMatch) {
          setIsResolving(false);
          return {
            item: localMatch,
            candidates: [],
            quantity: parsedCandidates.qty_in_box,
          };
        }
      }

      // 4. Search by name/terms
      for (const term of normalized_search_terms) {
        if (term.length < 2) continue;
        
        try {
          const response = await inventoryApi.searchItems(term);
          if (response.data?.success && response.data?.data?.length > 0) {
            const results = response.data.data;
            
            // If single result, return it directly
            if (results.length === 1) {
              setIsResolving(false);
              return {
                item: results[0],
                candidates: [],
                quantity: parsedCandidates.qty_in_box,
              };
            }
            
            // Multiple results - let user choose
            setCandidates(results);
            setIsResolving(false);
            return {
              item: null,
              candidates: results,
              quantity: parsedCandidates.qty_in_box,
            };
          }
        } catch {
          // Continue to next term
        }
      }

      // 5. Fallback: local fuzzy search
      if (allItems.length > 0 && normalized_search_terms.length > 0) {
        const term = normalized_search_terms[0].toLowerCase();
        const localMatches = allItems.filter(item => 
          item.name?.toLowerCase().includes(term) ||
          item.molecule?.toLowerCase().includes(term) ||
          item.item_code?.toLowerCase().includes(term)
        ).slice(0, 10);

        if (localMatches.length === 1) {
          setIsResolving(false);
          return {
            item: localMatches[0],
            candidates: [],
            quantity: parsedCandidates.qty_in_box,
          };
        }
        
        if (localMatches.length > 1) {
          setCandidates(localMatches);
          setIsResolving(false);
          return {
            item: null,
            candidates: localMatches,
            quantity: parsedCandidates.qty_in_box,
          };
        }
      }

      // No matches found
      setError('No matching items found for scanned code');
      setIsResolving(false);
      return {
        item: null,
        candidates: [],
        quantity: parsedCandidates.qty_in_box,
      };

    } catch (err) {
      console.error('Resolve error:', err);
      setError('Failed to resolve scanned code');
      setIsResolving(false);
      return {
        item: null,
        candidates: [],
        quantity: null,
      };
    }
  }, [allItems]);

  /**
   * Clear the resolver state
   */
  const clearResolver = useCallback(() => {
    setIsResolving(false);
    setCandidates([]);
    setSuggestedQuantity(null);
    setError(null);
  }, []);

  return {
    resolveCode,
    clearResolver,
    isResolving,
    candidates,
    suggestedQuantity,
    error,
    setCandidates,
  };
}

export default useScanResolver;
