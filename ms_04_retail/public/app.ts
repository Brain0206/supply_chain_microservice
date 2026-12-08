interface RetailUser {
  name: string;
  role: "OWNER" | "RETAIL_MANAGER" | "CASHIER";
  retail_id?: string;
}

interface Retail {
  id: string;
  name: string;
  code: string;
  is_active: boolean;
}

interface Commodity {
  id: string;
  name: string;
  selling_price: number;
  cost_price: number;
  is_active: boolean;
}

interface ApiError extends Error {
  status?: number;
  data?: unknown;
}

type StatusValue = boolean | null;

function getUser(): RetailUser | null {
  try {
    return JSON.parse(localStorage.getItem("retail_user") || "null") as RetailUser | null;
  } catch {
    return null;
  }
}

function requireAuth(roles?: readonly RetailUser["role"][]): RetailUser | null {
  const user = getUser();
  if (!user) {
    window.location.href = "login.html";
    return null;
  }
  if (roles && !roles.includes(user.role)) {
    alert("Anda tidak memiliki akses ke halaman ini.");
    window.location.href = user.role === "CASHIER" ? "kasir.html" : "index.html";
    return null;
  }
  return user;
}

async function logout(): Promise<void> {
  const token = localStorage.getItem("retail_token");
  if (token) {
    try {
      await fetch("/api/auth/logout", {
        method: "POST",
        headers: { Authorization: `Bearer ${token}` },
      });
    } catch (error) {
      console.error("Logout request failed:", error);
    }
  }
  localStorage.removeItem("retail_user");
  localStorage.removeItem("retail_token");
  localStorage.removeItem("isLoggedIn");
  window.location.href = "login.html";
}

function fmtRp(value: number | string): string {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
  }).format(Number(value || 0));
}

function fmtDate(value: string): string {
  if (!value) return "-";
  const date = new Date(value);
  return Number.isNaN(date.getTime()) ? value : date.toLocaleString("id-ID");
}

async function api<T = unknown>(path: string, options: RequestInit = {}): Promise<T> {
  const headers = new Headers(options.headers || {});
  if (!headers.has("Content-Type")) headers.set("Content-Type", "application/json");

  const token = localStorage.getItem("retail_token");
  if (token) headers.set("Authorization", `Bearer ${token}`);

  const response = await fetch(path, { ...options, headers });
  const text = await response.text();
  let data: T & { message?: string };

  try {
    data = text ? JSON.parse(text) as T & { message?: string } : {} as T & { message?: string };
  } catch {
    data = { message: text } as T & { message?: string };
  }

  if (!response.ok) {
    if (response.status === 401 && !path.startsWith("/api/auth/login")) {
      localStorage.removeItem("retail_user");
      localStorage.removeItem("retail_token");
      localStorage.removeItem("isLoggedIn");
      window.location.href = "login.html";
    }
    const error = new Error(data.message || "Permintaan gagal") as ApiError;
    error.status = response.status;
    error.data = data;
    throw error;
  }

  return data;
}

function qs(id: string): HTMLElement | null {
  return document.getElementById(id);
}

function renderNav(active: string): void {
  const user = getUser();
  const links = [
    { href: "index.html", label: "Dashboard", key: "dashboard", roles: ["OWNER", "RETAIL_MANAGER"] as const },
    { href: "kasir.html", label: "Kasir (POS)", key: "kasir", roles: ["OWNER", "RETAIL_MANAGER", "CASHIER"] as const },
    { href: "stok.html", label: "Stok Retail", key: "stok", roles: ["OWNER", "RETAIL_MANAGER", "CASHIER"] as const },
    { href: "restock.html", label: "Permintaan Restock", key: "restock", roles: ["OWNER", "RETAIL_MANAGER"] as const },
    { href: "produk.html", label: "Kelola Produk", key: "produk", roles: ["OWNER"] as const },
  ];

  const nav = document.getElementById("app-nav");
  if (!nav) return;

  const visible = links.filter(link => !user || (link.roles as readonly string[]).includes(user.role));
  nav.innerHTML = `
    <div class="brand">ms-04 Retail</div>
    <div class="links">${visible.map(link => `<a href="${link.href}" class="${active === link.key ? "active" : ""}">${link.label}</a>`).join("")}</div>
    <div class="userbox">${user ? `<span>${user.name} (${user.role})</span><button onclick="logout()" class="secondary small">Logout</button>` : ""}</div>
  `;
}

interface RetailOptions {
  includeAll?: boolean;
  allLabel?: string;
}

async function loadRetailOptions(
  selectId: string,
  { includeAll = false, allLabel = "Semua Retail" }: RetailOptions = {},
): Promise<Retail[]> {
  const select = qs(selectId) as HTMLSelectElement | null;
  if (!select) return [];

  const { data } = await api<{ data: Retail[] }>("/api/retails");
  const user = getUser();
  let retails = (data || []).filter(retail => retail.is_active);

  if (user && user.role !== "OWNER") {
    retails = retails.filter(retail => retail.id === user.retail_id);
  }

  select.innerHTML = `${includeAll ? `<option value="">${allLabel}</option>` : ""}` +
    retails.map(retail => `<option value="${retail.id}">${retail.name} (${retail.code})</option>`).join("");

  if (user?.retail_id && retails.some(retail => retail.id === user.retail_id)) {
    select.value = user.retail_id;
  }
  return retails;
}

async function loadCommodityOptions(selectId: string): Promise<Commodity[]> {
  const select = qs(selectId) as HTMLSelectElement | null;
  if (!select) return [];

  const { data } = await api<{ data: Commodity[] }>("/api/commodities");
  const items = (data || []).filter(commodity => commodity.is_active);
  select.innerHTML = items
    .map(commodity => `<option value="${commodity.id}" data-price="${commodity.selling_price}" data-cost="${commodity.cost_price}" data-name="${commodity.name}">${commodity.name} - ${fmtRp(commodity.selling_price)}</option>`)
    .join("");
  return items;
}

function setStatus(id: string, message: string, ok: StatusValue): void {
  const element = qs(id);
  if (!element) return;
  element.textContent = message;
  element.className = "status " + (ok === true ? "ok" : ok === false ? "err" : "");
}

Object.assign(window, {
  getUser,
  requireAuth,
  logout,
  fmtRp,
  fmtDate,
  api,
  qs,
  renderNav,
  loadRetailOptions,
  loadCommodityOptions,
  setStatus,
});
