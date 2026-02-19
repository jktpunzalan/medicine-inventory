import { useEffect, useMemo, useState } from 'react';
import inventoryApi from '../api/inventoryApi';

function pad2(n) {
  return String(n).padStart(2, '0');
}

function downloadBlob(blob, filename) {
  const url = window.URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  a.remove();
  window.URL.revokeObjectURL(url);
}

function filenameFromContentDisposition(headerValue) {
  if (!headerValue) return null;
  const match = /filename\*=UTF-8''([^;]+)|filename="?([^";]+)"?/i.exec(headerValue);
  const raw = match?.[1] || match?.[2];
  if (!raw) return null;
  try {
    return decodeURIComponent(raw);
  } catch {
    return raw;
  }
}

export default function MonthlyConsumptionPage() {
  const now = new Date();

  const [month, setMonth] = useState(now.getMonth() + 1);
  const [year, setYear] = useState(now.getFullYear());
  const [format, setFormat] = useState('xlsx');

  const [selectedFile, setSelectedFile] = useState(null);
  const [preview, setPreview] = useState([]);
  const [errors, setErrors] = useState([]);
  const [stats, setStats] = useState(null);
  const [batch, setBatch] = useState(null);
  const [loading, setLoading] = useState(false);
  const [message, setMessage] = useState(null);

  const canPreview = useMemo(() => !!selectedFile && !loading, [selectedFile, loading]);
  const canImport = useMemo(() => !!selectedFile && preview.length > 0 && errors.length === 0 && !loading, [selectedFile, preview, errors, loading]);

  useEffect(() => {
    setPreview([]);
    setErrors([]);
    setStats(null);
    setBatch(null);
    setMessage(null);
  }, [month, year]);

  const handleDownloadTemplate = async () => {
    setLoading(true);
    setMessage(null);

    try {
      const response = await inventoryApi.downloadMonthlyConsumptionTemplate({ month, year, format });

      const cd = response?.headers?.['content-disposition'] || response?.headers?.['Content-Disposition'];
      const headerFilename = filenameFromContentDisposition(cd);
      const fallbackFilename = `monthly-consumption-template-${year}-${pad2(month)}.${format}`;
      const filename = headerFilename || fallbackFilename;

      const blob = new Blob([response.data], {
        type:
          format === 'csv'
            ? 'text/csv'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
      });

      downloadBlob(blob, filename);
      setMessage({ type: 'success', text: 'Template downloaded.' });
    } catch (error) {
      const status = error?.response?.status;
      const serverMessage = error?.response?.data?.message;
      setMessage({
        type: 'error',
        text: `Failed to download template${status ? ` (HTTP ${status})` : ''}${serverMessage ? `: ${serverMessage}` : ''}`,
      });
    } finally {
      setLoading(false);
    }
  };

  const handlePreview = async () => {
    if (!selectedFile) return;

    setLoading(true);
    setMessage(null);
    setErrors([]);
    setPreview([]);
    setStats(null);
    setBatch(null);

    try {
      const response = await inventoryApi.previewMonthlyConsumptionImport({ month, year, file: selectedFile });
      setPreview(response?.data?.preview || []);
      setErrors(response?.data?.errors || []);
      setStats(response?.data?.stats || null);

      if (response?.data?.success) {
        setMessage({ type: 'success', text: 'Preview generated. Review the rows, then confirm import.' });
      } else {
        setMessage({ type: 'error', text: response?.data?.message || 'Preview failed.' });
      }
    } catch (error) {
      const status = error?.response?.status;
      const serverMessage = error?.response?.data?.message;
      const backendError = error?.response?.data?.error;
      setMessage({
        type: 'error',
        text: `Preview failed${status ? ` (HTTP ${status})` : ''}${serverMessage ? `: ${serverMessage}` : ''}${backendError ? ` (${backendError})` : ''}`,
      });
    } finally {
      setLoading(false);
    }
  };

  const handleImport = async () => {
    if (!selectedFile) return;

    setLoading(true);
    setMessage(null);

    try {
      const response = await inventoryApi.importMonthlyConsumption({ month, year, file: selectedFile });
      setPreview(response?.data?.preview || []);
      setErrors(response?.data?.errors || []);
      setStats(response?.data?.stats || null);
      setBatch(response?.data?.batch || null);

      if (response?.data?.success) {
        setMessage({ type: 'success', text: response?.data?.message || 'Import completed.' });
      } else {
        setMessage({ type: 'error', text: response?.data?.message || 'Import failed.' });
      }
    } catch (error) {
      const status = error?.response?.status;
      const serverMessage = error?.response?.data?.message;
      const backendError = error?.response?.data?.error;
      setMessage({
        type: 'error',
        text: `Import failed${status ? ` (HTTP ${status})` : ''}${serverMessage ? `: ${serverMessage}` : ''}${backendError ? ` (${backendError})` : ''}`,
      });
    } finally {
      setLoading(false);
    }
  };

  return (
    <div>
      <div className="flex items-start justify-between gap-4">
        <div>
          <h2 className="text-lg font-semibold text-gray-900">Monthly Consumption</h2>
          <p className="text-sm text-gray-600">
            Download a template, fill in monthly consumption per medicine, preview, then import.
          </p>
        </div>
      </div>

      {message ? (
        <div
          className={`mt-4 rounded-md border px-4 py-3 text-sm ${
            message.type === 'success'
              ? 'border-green-200 bg-green-50 text-green-900'
              : message.type === 'warning'
              ? 'border-amber-200 bg-amber-50 text-amber-900'
              : 'border-red-200 bg-red-50 text-red-900'
          }`}
        >
          {message.text}
        </div>
      ) : null}

      <div className="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div>
          <label className="block text-sm font-medium text-gray-700">Month</label>
          <select
            className="mt-1 w-full rounded-md border-gray-300"
            value={month}
            onChange={(e) => setMonth(parseInt(e.target.value, 10))}
            disabled={loading}
          >
            {Array.from({ length: 12 }).map((_, idx) => (
              <option key={idx + 1} value={idx + 1}>
                {idx + 1}
              </option>
            ))}
          </select>
        </div>

        <div>
          <label className="block text-sm font-medium text-gray-700">Year</label>
          <input
            type="number"
            className="mt-1 w-full rounded-md border-gray-300"
            value={year}
            onChange={(e) => setYear(parseInt(e.target.value, 10))}
            disabled={loading}
            min={2000}
            max={2100}
          />
        </div>

        <div>
          <label className="block text-sm font-medium text-gray-700">Template Format</label>
          <select
            className="mt-1 w-full rounded-md border-gray-300"
            value={format}
            onChange={(e) => setFormat(e.target.value)}
            disabled={loading}
          >
            <option value="xlsx">XLSX</option>
            <option value="csv">CSV</option>
          </select>
        </div>
      </div>

      <div className="mt-4 flex flex-wrap gap-2">
        <button
          type="button"
          className="btn-primary"
          onClick={handleDownloadTemplate}
          disabled={loading}
        >
          Download Template
        </button>

        <button
          type="button"
          className="btn-secondary"
          onClick={handlePreview}
          disabled={!canPreview}
        >
          Preview Upload
        </button>

        <button
          type="button"
          className="btn-primary"
          onClick={handleImport}
          disabled={!canImport}
        >
          Confirm Import
        </button>
      </div>

      <div className="mt-4">
        <label className="block text-sm font-medium text-gray-700">Upload File (XLSX or CSV)</label>
        <input
          type="file"
          accept=".xlsx,.xls,.csv"
          className="mt-1 block w-full text-sm"
          disabled={loading}
          onChange={(e) => {
            const f = e.target.files?.[0] || null;
            setSelectedFile(f);
            setPreview([]);
            setErrors([]);
            setStats(null);
            setBatch(null);
            setMessage(null);
          }}
        />
        {selectedFile ? (
          <p className="mt-1 text-xs text-gray-500">Selected: {selectedFile.name}</p>
        ) : null}
      </div>

      {stats ? (
        <div className="mt-4 rounded-md border border-gray-200 bg-white p-4 text-sm">
          <div className="font-medium text-gray-900">Summary</div>
          <div className="mt-2 grid grid-cols-1 gap-1 text-gray-700">
            {'rows_parsed' in stats ? <div>Rows parsed: {stats.rows_parsed}</div> : null}
            {'rows_imported' in stats ? <div>Rows imported: {stats.rows_imported}</div> : null}
            {'created' in stats ? <div>Created: {stats.created}</div> : null}
            {'updated' in stats ? <div>Updated: {stats.updated}</div> : null}
            {'skipped' in stats ? <div>Skipped: {stats.skipped}</div> : null}
          </div>
          {batch ? (
            <div className="mt-2 text-xs text-gray-500">Batch ID: {batch.id}</div>
          ) : null}
        </div>
      ) : null}

      {errors && errors.length > 0 ? (
        <div className="mt-4 rounded-md border border-red-200 bg-red-50 p-4 text-sm text-red-900">
          <div className="font-medium">Errors ({errors.length})</div>
          <div className="mt-2 max-h-56 overflow-auto">
            <ul className="list-disc pl-5">
              {errors.slice(0, 50).map((e, idx) => (
                <li key={idx}>
                  Row {e.row ?? '-'}: {e.message}
                </li>
              ))}
            </ul>
          </div>
          {errors.length > 50 ? (
            <div className="mt-2 text-xs">Showing first 50 errors.</div>
          ) : null}
        </div>
      ) : null}

      {preview && preview.length > 0 ? (
        <div className="mt-4 overflow-hidden rounded-md border border-gray-200 bg-white">
          <div className="border-b border-gray-200 px-4 py-3 text-sm font-medium text-gray-900">
            Preview (first {preview.length} rows)
          </div>
          <div className="overflow-auto">
            <table className="min-w-full text-sm">
              <thead className="bg-gray-50 text-gray-700">
                <tr>
                  <th className="px-3 py-2 text-left">ATC Code</th>
                  <th className="px-3 py-2 text-left">Generic Name</th>
                  <th className="px-3 py-2 text-right">Monthly Consumption</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-100">
                {preview.map((r) => (
                  <tr key={`${r.row}-${r.atc_code}`}>
                    <td className="px-3 py-2 font-mono text-xs">{r.atc_code}</td>
                    <td className="px-3 py-2">{r.generic_name}</td>
                    <td className="px-3 py-2 text-right">{r.monthly_consumption}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      ) : null}
    </div>
  );
}
