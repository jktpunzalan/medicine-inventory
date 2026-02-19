import { useEffect, useRef, useState, useCallback } from 'react';
import { Html5Qrcode, Html5QrcodeSupportedFormats } from 'html5-qrcode';

const SCAN_TIMEOUT_MS = 15000; // 15 seconds timeout

/**
 * ScanCodeModal - Full-screen mobile scanner with iOS/Android support
 * 
 * Props:
 * - open: boolean - Whether modal is visible
 * - onClose: () => void - Called when modal closes
 * - onDecoded: (rawCode: string) => void - Called when code is successfully decoded
 * - onFailure: (error: string) => void - Called when scanning fails
 */
export default function ScanCodeModal({ open, onClose, onDecoded, onFailure }) {
  const [scannerState, setScannerState] = useState('idle'); // idle | starting | scanning | timeout | error
  const [errorMessage, setErrorMessage] = useState('');
  const [hasTorch, setHasTorch] = useState(false);
  const [torchOn, setTorchOn] = useState(false);
  const [cameras, setCameras] = useState([]);
  const [selectedCameraId, setSelectedCameraId] = useState(null);
  const [scanAttempts, setScanAttempts] = useState(0);
  const [lastScanTime, setLastScanTime] = useState(null);
  
  const html5QrCodeRef = useRef(null);
  const timeoutRef = useRef(null);
  const scanAttemptsRef = useRef(0);

  // Check if we're in a secure context (HTTPS or localhost)
  const isSecureContext = typeof window !== 'undefined' && (
    window.isSecureContext || 
    window.location.protocol === 'https:' || 
    window.location.hostname === 'localhost' ||
    window.location.hostname === '127.0.0.1'
  );

  // Detect iOS
  const isIOS = typeof navigator !== 'undefined' && /iPad|iPhone|iPod/.test(navigator.userAgent);

  // Cleanup function
  const cleanup = useCallback(async () => {
    if (timeoutRef.current) {
      clearTimeout(timeoutRef.current);
      timeoutRef.current = null;
    }
    
    if (html5QrCodeRef.current) {
      try {
        const state = html5QrCodeRef.current.getState();
        if (state === 2) { // SCANNING
          await html5QrCodeRef.current.stop();
        }
        html5QrCodeRef.current.clear();
      } catch (err) {
        console.warn('Cleanup warning:', err);
      }
      html5QrCodeRef.current = null;
    }
    
    // Manually clear the container to ensure fresh start on next scan
    const container = document.getElementById('scan-code-reader');
    if (container) {
      container.innerHTML = '';
    }
    
    setTorchOn(false);
    setHasTorch(false);
  }, []);

  // Get available cameras
  const getCameras = useCallback(async () => {
    try {
      const devices = await Html5Qrcode.getCameras();
      setCameras(devices);
      
      // Prefer back camera
      const backCamera = devices.find(d => 
        d.label.toLowerCase().includes('back') || 
        d.label.toLowerCase().includes('rear') ||
        d.label.toLowerCase().includes('environment')
      );
      
      if (backCamera) {
        setSelectedCameraId(backCamera.id);
      } else if (devices.length > 0) {
        setSelectedCameraId(devices[0].id);
      }
      
      return devices;
    } catch (err) {
      console.error('Failed to get cameras:', err);
      return [];
    }
  }, []);

  // Start scanning
  const startScanning = useCallback(async () => {
    if (!isSecureContext) {
      setErrorMessage('Camera scanning requires HTTPS. Please access via secure link.');
      setScannerState('error');
      return;
    }

    setScannerState('starting');
    setErrorMessage('');

    // Clean up any previous scanner instance first
    if (html5QrCodeRef.current) {
      try {
        const state = html5QrCodeRef.current.getState();
        if (state === 2) {
          await html5QrCodeRef.current.stop();
        }
        html5QrCodeRef.current.clear();
      } catch (err) {
        console.warn('Pre-start cleanup warning:', err);
      }
      html5QrCodeRef.current = null;
    }

    // Clear the container before starting
    const container = document.getElementById('scan-code-reader');
    if (container) {
      container.innerHTML = '';
    }

    // Small delay to ensure DOM is ready
    await new Promise(resolve => setTimeout(resolve, 100));

    try {
      // Get cameras first if not already done
      let cameraId = selectedCameraId;
      if (!cameraId) {
        const devices = await getCameras();
        if (devices.length === 0) {
          throw new Error('No camera devices found');
        }
        cameraId = devices[0].id;
      }

      // Create scanner instance
      const html5QrCode = new Html5Qrcode('scan-code-reader', {
        formatsToSupport: [
          Html5QrcodeSupportedFormats.QR_CODE,
          Html5QrcodeSupportedFormats.CODE_128,
          Html5QrcodeSupportedFormats.CODE_39,
          Html5QrcodeSupportedFormats.EAN_13,
          Html5QrcodeSupportedFormats.EAN_8,
          Html5QrcodeSupportedFormats.UPC_A,
          Html5QrcodeSupportedFormats.UPC_E,
          Html5QrcodeSupportedFormats.DATA_MATRIX,
        ],
        verbose: false,
      });
      html5QrCodeRef.current = html5QrCode;

      const config = {
        fps: 10,
        qrbox: { width: 280, height: 180 },
        aspectRatio: 1.0,
        disableFlip: false,
      };

      // Use facingMode for better iOS compatibility
      const cameraConfig = isIOS 
        ? { facingMode: 'environment' }
        : cameraId;

      await html5QrCode.start(
        cameraConfig,
        config,
        (decodedText) => {
          // Success! Stop scanning and notify
          cleanup();
          setScannerState('idle');
          onDecoded(decodedText);
        },
        (errorMessage) => {
          // QR decode attempt (this fires frequently during scanning)
          // Update scan attempts counter for visual feedback
          scanAttemptsRef.current += 1;
          if (scanAttemptsRef.current % 10 === 0) {
            setScanAttempts(scanAttemptsRef.current);
            setLastScanTime(Date.now());
          }
        }
      );

      setScannerState('scanning');
      setScanAttempts(0);
      scanAttemptsRef.current = 0;

      // Check torch availability (may not work on iOS)
      try {
        const torchSupported = await html5QrCode.getRunningTrackCameraCapabilities()?.torchFeature?.();
        setHasTorch(!!torchSupported);
      } catch {
        setHasTorch(false);
      }

      // Set timeout
      timeoutRef.current = setTimeout(() => {
        setScannerState('timeout');
      }, SCAN_TIMEOUT_MS);

    } catch (err) {
      console.error('Scanner start error:', err);
      let message = 'Unable to access camera.';
      
      if (err.name === 'NotAllowedError' || err.message?.includes('Permission')) {
        message = 'Camera permission denied. Please allow camera access and try again.';
      } else if (err.name === 'NotFoundError' || err.message?.includes('No camera')) {
        message = 'No camera found on this device.';
      } else if (err.name === 'NotReadableError') {
        message = 'Camera is in use by another app. Please close other apps and try again.';
      } else if (err.message) {
        message = err.message;
      }
      
      setErrorMessage(message);
      setScannerState('error');
      cleanup();
    }
  }, [isSecureContext, selectedCameraId, getCameras, isIOS, cleanup, onDecoded]);

  // Stop scanning
  const stopScanning = useCallback(async () => {
    await cleanup();
    setScannerState('idle');
  }, [cleanup]);

  // Toggle torch
  const toggleTorch = useCallback(async () => {
    if (!html5QrCodeRef.current || !hasTorch) return;
    
    try {
      const newState = !torchOn;
      await html5QrCodeRef.current.applyVideoConstraints({
        advanced: [{ torch: newState }]
      });
      setTorchOn(newState);
    } catch (err) {
      console.warn('Torch toggle failed:', err);
    }
  }, [hasTorch, torchOn]);

  // Switch camera
  const switchCamera = useCallback(async () => {
    if (cameras.length < 2) return;
    
    const currentIdx = cameras.findIndex(c => c.id === selectedCameraId);
    const nextIdx = (currentIdx + 1) % cameras.length;
    const nextCamera = cameras[nextIdx];
    
    await stopScanning();
    setSelectedCameraId(nextCamera.id);
    // Will need to restart scanning
    setScannerState('idle');
  }, [cameras, selectedCameraId, stopScanning]);

  // Handle retry
  const handleRetry = useCallback(() => {
    setScannerState('idle');
    setErrorMessage('');
    startScanning();
  }, [startScanning]);

  // Handle use search (close and signal failure)
  const handleUseSearch = useCallback(() => {
    cleanup();
    setScannerState('idle');
    onFailure('User chose manual search');
    onClose();
  }, [cleanup, onFailure, onClose]);

  // Handle close
  const handleClose = useCallback(() => {
    cleanup();
    setScannerState('idle');
    onClose();
  }, [cleanup, onClose]);

  // Cleanup on unmount or close
  useEffect(() => {
    if (!open) {
      cleanup();
      setScannerState('idle');
    }
    return () => {
      cleanup();
    };
  }, [open, cleanup]);

  if (!open) return null;

  return (
    <div className="fixed inset-0 z-50 bg-black flex flex-col">
      {/* Header */}
      <div className="flex items-center justify-between p-4 bg-gray-900 text-white">
        <h2 className="text-lg font-semibold">Scan Code</h2>
        <button
          onClick={handleClose}
          className="p-2 hover:bg-gray-700 rounded-lg"
          aria-label="Close"
        >
          <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      {/* Scanner Area */}
      <div className="flex-1 flex flex-col items-center justify-center p-4">
        {/* Idle state - Show start button */}
        {scannerState === 'idle' && (
          <div className="text-center space-y-6">
            <div className="w-24 h-24 mx-auto rounded-full bg-primary-100 flex items-center justify-center">
              <svg className="w-12 h-12 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
              </svg>
            </div>
            <p className="text-gray-300">Position the barcode or QR code within the frame</p>
            <button
              onClick={startScanning}
              className="px-8 py-4 bg-primary-600 text-white rounded-xl text-lg font-semibold hover:bg-primary-700 transition-colors"
            >
              Start Scan
            </button>
            {isIOS && (
              <p className="text-gray-500 text-sm">
                Tip: On iOS, allow camera access when prompted
              </p>
            )}
          </div>
        )}

        {/* Scanning/Starting state - scanner container must exist for html5-qrcode */}
        {(scannerState === 'scanning' || scannerState === 'starting') && (
          <div className="w-full max-w-md space-y-4">
            {/* Scanner container - must always exist for html5-qrcode to render into */}
            <div className="relative">
              <div 
                id="scan-code-reader" 
                className="rounded-xl overflow-hidden border-4 border-primary-500 bg-gray-900"
                style={{ minHeight: '300px' }}
              ></div>
              
              {/* Scanning overlay with visual feedback */}
              {scannerState === 'scanning' && (
                <div className="absolute bottom-2 left-2 right-2 flex justify-between items-center">
                  <div className="bg-black bg-opacity-60 text-white text-xs px-2 py-1 rounded flex items-center gap-2">
                    <span className="inline-block w-2 h-2 bg-green-500 rounded-full animate-pulse"></span>
                    Scanning...
                  </div>
                  {scanAttempts > 0 && (
                    <div className="bg-black bg-opacity-60 text-white text-xs px-2 py-1 rounded">
                      {scanAttempts} frames checked
                    </div>
                  )}
                </div>
              )}
              
              {/* Starting overlay */}
              {scannerState === 'starting' && (
                <div className="absolute inset-0 flex items-center justify-center bg-gray-900 bg-opacity-80">
                  <div className="text-center">
                    <div className="animate-spin rounded-full h-10 w-10 border-4 border-primary-500 border-t-transparent mx-auto mb-2"></div>
                    <p className="text-white text-sm">Starting camera...</p>
                  </div>
                </div>
              )}
            </div>
            
            {/* Controls - only show when actively scanning */}
            {scannerState === 'scanning' && (
              <>
                <div className="flex justify-center gap-4">
                  {hasTorch && (
                    <button
                      onClick={toggleTorch}
                      className={`p-3 rounded-full ${torchOn ? 'bg-yellow-500' : 'bg-gray-700'} text-white`}
                      aria-label="Toggle flashlight"
                    >
                      <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
                      </svg>
                    </button>
                  )}
                  {cameras.length > 1 && (
                    <button
                      onClick={switchCamera}
                      className="p-3 rounded-full bg-gray-700 text-white"
                      aria-label="Switch camera"
                    >
                      <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                      </svg>
                    </button>
                  )}
                  <button
                    onClick={stopScanning}
                    className="p-3 rounded-full bg-red-600 text-white"
                    aria-label="Stop scanning"
                  >
                    <svg className="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 18L18 6M6 6l12 12" />
                    </svg>
                  </button>
                </div>
                
                <p className="text-center text-gray-400 text-sm">
                  Point camera at barcode or QR code
                </p>
              </>
            )}
          </div>
        )}

        {/* Timeout state */}
        {scannerState === 'timeout' && (
          <div className="text-center space-y-6 max-w-sm">
            <div className="w-20 h-20 mx-auto rounded-full bg-amber-100 flex items-center justify-center">
              <svg className="w-10 h-10 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
            <div>
              <h3 className="text-white text-lg font-semibold mb-2">Unable to read code</h3>
              <p className="text-gray-400">
                The scanner couldn't decode the barcode. Please try again or use the search bar.
              </p>
            </div>
            <div className="flex flex-col gap-3">
              <button
                onClick={handleRetry}
                className="w-full px-6 py-3 bg-primary-600 text-white rounded-lg font-semibold hover:bg-primary-700"
              >
                Retry Scan
              </button>
              <button
                onClick={handleUseSearch}
                className="w-full px-6 py-3 bg-gray-700 text-white rounded-lg font-semibold hover:bg-gray-600"
              >
                Use Search
              </button>
            </div>
          </div>
        )}

        {/* Error state */}
        {scannerState === 'error' && (
          <div className="text-center space-y-6 max-w-sm">
            <div className="w-20 h-20 mx-auto rounded-full bg-red-100 flex items-center justify-center">
              <svg className="w-10 h-10 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
              </svg>
            </div>
            <div>
              <h3 className="text-white text-lg font-semibold mb-2">Camera Error</h3>
              <p className="text-gray-400">{errorMessage}</p>
            </div>
            <div className="flex flex-col gap-3">
              <button
                onClick={handleRetry}
                className="w-full px-6 py-3 bg-primary-600 text-white rounded-lg font-semibold hover:bg-primary-700"
              >
                Try Again
              </button>
              <button
                onClick={handleUseSearch}
                className="w-full px-6 py-3 bg-gray-700 text-white rounded-lg font-semibold hover:bg-gray-600"
              >
                Use Search Instead
              </button>
            </div>
          </div>
        )}
      </div>

      {/* Hidden scanner container for idle/timeout/error states */}
      {(scannerState !== 'scanning' && scannerState !== 'starting') && (
        <div id="scan-code-reader" className="hidden"></div>
      )}
    </div>
  );
}
