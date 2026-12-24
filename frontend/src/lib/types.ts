export interface User {
  id: number;
  name: string;
  email: string;
}

export interface Organization {
  id: string;
  name: string;
  slug: string;
  is_owner?: boolean;
}

export interface Project {
  id: string;
  name: string;
  website_url: string;
}

export interface Scan {
  id: string;
  status: "queued" | "processing" | "completed" | "failed";
  requested_url: string;
  project_id: string;
  project_name: string;
  created_at?: string;
}

export interface ApiData<T> {
  data: T;
}

export interface AuthResponse {
  user: User;
}
