import client from './client'

export const inventoryApi = {
  openingStock: (payload) => client.post('/inventory/opening-stock', payload),
  balances: (params) => client.get('/inventory/stock-balances', { params }),
  movements: (params) => client.get('/inventory/stock-movements', { params }),
  valuation: (params) => client.get('/inventory/valuation', { params }),
  reconcile: () => client.get('/inventory/reconcile'),

  transfers: (params) => client.get('/warehouse-transfers', { params }),
  transfer: (id) => client.get(`/warehouse-transfers/${id}`),
  createTransfer: (payload) => client.post('/warehouse-transfers', payload),
  grn: (params) => client.get('/warehouse-transfers/grn', { params }),
}
