import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
  vus: 20,
  duration: '30s',
  thresholds: {
    http_req_duration: ['p(95)<1000'],
    http_req_failed: ['rate<0.01'],
  },
};

const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8000';

export function setup() {
  const res = http.post(`${BASE_URL}/api/v1/auth/login`, JSON.stringify({
    mobile: __ENV.API_MOBILE || 'owner@mandierp.local',
    password: __ENV.API_PASSWORD || 'password',
    device_name: 'k6-load-test',
  }), { headers: { 'Content-Type': 'application/json' } });

  return { token: res.json('token') };
}

export default function (data) {
  const headers = {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'Authorization': `Bearer ${data.token}`,
  };

  const dash = http.get(`${BASE_URL}/api/v1/dashboard/summary`, { headers });
  check(dash, { 'dashboard 200': (r) => r.status === 200 });

  const lots = http.get(`${BASE_URL}/api/v1/stock/lots`, { headers });
  check(lots, { 'lots 200': (r) => r.status === 200 });

  sleep(0.5);
}
