export type ApiEnvelope<T> = {
  success: boolean;
  message?: string;
  data?: T;
};

export class ApiError extends Error {
  readonly status: number;

  constructor(message: string, status: number) {
    super(message);
    this.name = "ApiError";
    this.status = status;
  }
}

const apiBaseUrl = (import.meta.env.VITE_API_BASE_URL || "/backend/api.php").replace(/\/$/, "");

export async function apiRequest<T>(
  path: string,
  options: {
    method?: string;
    token?: string;
    body?: unknown;
  } = {},
): Promise<T> {
  const headers = new Headers();
  if (options.body !== undefined) headers.set("Content-Type", "application/json");
  if (options.token) headers.set("Authorization", `Bearer ${options.token}`);

  const response = await fetch(`${apiBaseUrl}${path}`, {
    method: options.method || "GET",
    headers,
    body: options.body === undefined ? undefined : JSON.stringify(options.body),
  });
  const payload = await response.json().catch(() => ({})) as {
    message?: string;
  };
  if (!response.ok) {
    throw new ApiError(payload.message || "The request could not be completed.", response.status);
  }
  return payload as T;
}

export async function uploadImage(file: File, token: string): Promise<string> {
  const form = new FormData();
  form.append("image", file);
  const response = await fetch(`${apiBaseUrl}/uploads/image`, {
    method: "POST",
    headers: { Authorization: `Bearer ${token}` },
    body: form,
  });
  const payload = await response.json().catch(() => ({})) as {
    message?: string;
    data?: { image_path?: string };
  };
  if (!response.ok || !payload.data?.image_path) {
    throw new ApiError(payload.message || "The image could not be uploaded.", response.status);
  }
  return payload.data.image_path;
}
