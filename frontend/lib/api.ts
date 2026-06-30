const API_BASE_URL = process.env.NEXT_PUBLIC_API_BASE_URL;

export async function apiFetch(endpoint: string, options: RequestInit = {}, skipAuth: boolean = false) {
  const token = typeof window !== 'undefined' ? localStorage.getItem('token') : null;

  const headers = new Headers(options.headers || {});

  if (!headers.has('Content-Type') && !(options.body instanceof FormData)) {
    headers.set('Content-Type', 'application/json');
  }

  // Only add Authorization header if token exists and skipAuth is not set
  if (token && !skipAuth) {
    headers.set('Authorization', `Bearer ${token}`);
  }

  const response = await fetch(`${API_BASE_URL}${endpoint}`, {
    ...options,
    headers,
  });

  return response;
}

// Profile API functions
export async function getProfile(userId: string) {
  const res = await apiFetch(`/users/${userId}`);
  if (!res.ok) {
    throw new Error('Failed to fetch profile');
  }
  const data = await res.json();
  return data.data;
}

export async function updateProfile(userId: string, updates: { first_name?: string; last_name?: string; phone?: string; avatar_path?: string | null }) {
  const res = await apiFetch(`/users/${userId}`, {
    method: 'PUT',
    body: JSON.stringify(updates),
  });
  if (!res.ok) {
    throw new Error('Failed to update profile');
  }
  const data = await res.json();
  return data.data;
}

export async function getAvatarUploadUrl(extension: string = 'jpg') {
  const res = await apiFetch('/users/upload-url', {
    method: 'POST',
    body: JSON.stringify({ extension }),
  });
  if (!res.ok) {
    throw new Error('Failed to get upload URL');
  }
  const data = await res.json();
  return data;
}

// Course API functions
export async function getCourses(params: { per_page?: number; search?: string; tags?: string[] } = {}) {
  const queryParams = new URLSearchParams();
  if (params.per_page) queryParams.append('per_page', params.per_page.toString());
  if (params.search) queryParams.append('search', params.search);
  if (params.tags && params.tags.length > 0) {
    params.tags.forEach(tag => queryParams.append('tags[]', tag));
  }

  const res = await apiFetch(`/courses?${queryParams.toString()}`, {}, true);
  if (!res.ok) {
    throw new Error('Failed to fetch courses');
  }
  return res.json();
}

export async function getCourse(slug: string) {
  const res = await apiFetch(`/courses/${slug}`, {}, true);
  if (!res.ok) {
    throw new Error('Failed to fetch course');
  }
  const data = await res.json();
  return data.data;
}

// Enrollment API functions
export async function enrollInCourse(courseSlug: string) {
  const res = await apiFetch(`/courses/${courseSlug}/enrollments`, {
    method: 'POST',
  });
  if (!res.ok) {
    throw new Error('Failed to enroll in course');
  }
  const data = await res.json();
  return data.data;
}

export async function unenrollFromCourse(enrollmentId: string) {
  const res = await apiFetch(`/enrollments/${enrollmentId}`, {
    method: 'DELETE',
  });
  if (!res.ok && res.status !== 204) {
    throw new Error('Failed to unenroll from course');
  }
}
