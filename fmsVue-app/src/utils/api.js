import axios from 'axios'

const api = axios.create({
  baseURL: 'http://localhost:8000/api',
})

// Add token to requests
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

// Handle token expiration
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('auth_token')
      localStorage.removeItem('user')
      window.location.href = '/'
    }
    return Promise.reject(error)
  }
)

// Add user management methods
export const authAPI = {
  getUser: () => api.get('/user'),
  logout: () => api.post('/logout'),
}

export const treasuryAPI = {
  dashboard: () => api.get('/treasury/dashboard'),
  // Add other treasury endpoints as needed
}

export const accountingAPI = {
  dashboard: () => api.get('/accounting/dashboard'),
  // Add other accounting endpoints as needed
}



export default api