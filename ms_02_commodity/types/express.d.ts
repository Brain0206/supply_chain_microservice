export interface AuthUser {
  id: string;
  username?: string;
  name: string;
  role: string;
}

declare global {
  namespace Express {
    interface Request {
      user: AuthUser;
    }
  }
}

export {};
