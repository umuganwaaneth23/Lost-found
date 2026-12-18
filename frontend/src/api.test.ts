import { afterEach, describe, expect, it, vi } from "vitest";
import { apiRequest, ApiError } from "./api";

describe("API client", () => {
  afterEach(() => {
    vi.restoreAllMocks();
  });

  it("sends bearer auth and JSON bodies to the Express API", async () => {
    const fetchMock = vi.spyOn(globalThis, "fetch").mockResolvedValue(
      new Response(JSON.stringify({ success: true, data: { user_id: 7 } }), {
        status: 200,
        headers: { "Content-Type": "application/json" },
      }),
    );

    await expect(apiRequest("/auth/profile", {
      method: "PUT",
      token: "test-token",
      body: { full_name: "Test User" },
    })).resolves.toEqual({ success: true, data: { user_id: 7 } });

    expect(fetchMock).toHaveBeenCalledWith("/backend/api.php/auth/profile", expect.objectContaining({
      method: "PUT",
      headers: expect.any(Headers),
      body: JSON.stringify({ full_name: "Test User" }),
    }));
    const request = fetchMock.mock.calls[0][1] as RequestInit;
    expect(new Headers(request.headers).get("Authorization")).toBe("Bearer test-token");
  });

  it("surfaces API errors with the HTTP status", async () => {
    vi.spyOn(globalThis, "fetch").mockResolvedValue(
      new Response(JSON.stringify({ message: "Invalid email or password." }), { status: 401 }),
    );

    await expect(apiRequest("/auth/login", {
      method: "POST",
      body: { email: "bad@example.com", password: "wrong" },
    })).rejects.toMatchObject<ApiError>({
      name: "ApiError",
      message: "Invalid email or password.",
      status: 401,
    });
  });
});
