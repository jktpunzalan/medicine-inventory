import axiosInstance from '../utils/axiosConfig';

export const inventoryApi = {
  login: (payload) => {
    return axiosInstance.post('/login', payload);
  },

  getMe: () => {
    return axiosInstance.get('/me');
  },

  logout: () => {
    return axiosInstance.post('/logout');
  },

  // Inventory
  getTodayInventory: (date = null) => {
    const params = date ? { date } : {};
    return axiosInstance.get('/inventory/today', { params });
  },

  getTodayLog: (date = null) => {
    const params = date ? { date } : {};
    return axiosInstance.get('/inventory/today-log', { params });
  },

  submitDailyInventory: (data) => {
    return axiosInstance.post('/inventory/daily', data);
  },

  getStockStatus: (date = null) => {
    const params = date ? { date } : {};
    return axiosInstance.get('/inventory/stock-status', { params });
  },

  // Items
  getItems: (params = {}) => {
    return axiosInstance.get('/items', { params });
  },

  getItem: (id) => {
    return axiosInstance.get(`/items/${id}`);
  },

  lookupItem: ({ atc_code, item_code }) => {
    const params = {};
    if (atc_code) params.atc_code = atc_code;
    if (item_code) params.item_code = item_code;
    return axiosInstance.get('/items/lookup', { params });
  },

  searchItems: (q) => {
    return axiosInstance.get('/items/search', { params: { q } });
  },

  // Deliveries
  getDeliveries: (params = {}) => {
    return axiosInstance.get('/deliveries', { params });
  },

  createDelivery: (payload) => {
    return axiosInstance.post('/deliveries', payload);
  },

  // Monthly Consumption
  downloadMonthlyConsumptionTemplate: ({ month, year, format = 'xlsx' }) => {
    return axiosInstance.get('/monthly-consumption/template', {
      params: { month, year, format },
      responseType: 'arraybuffer',
    });
  },

  previewMonthlyConsumptionImport: ({ month, year, file }) => {
    const form = new FormData();
    form.append('month', String(month));
    form.append('year', String(year));
    form.append('dry_run', '1');
    form.append('file', file);
    return axiosInstance.post('/monthly-consumption/import', form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
  },

  importMonthlyConsumption: ({ month, year, file }) => {
    const form = new FormData();
    form.append('month', String(month));
    form.append('year', String(year));
    form.append('dry_run', '0');
    form.append('file', file);
    return axiosInstance.post('/monthly-consumption/import', form, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });
  },

  getMonthlyConsumption: ({ month, year }) => {
    return axiosInstance.get('/monthly-consumption', { params: { month, year } });
  },
};

export default inventoryApi;
