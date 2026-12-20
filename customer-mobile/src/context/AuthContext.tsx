import { createContext, ReactNode, useContext, useState } from "react";
import type { CustomerProfile } from "../services/auth";

type AuthContextType = {
  customer: CustomerProfile | null;
  signIn: (customer: CustomerProfile) => void;
  signOut: () => void;
};

const AuthContext = createContext<AuthContextType | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [customer, setCustomer] = useState<CustomerProfile | null>(null);

  return (
    <AuthContext.Provider
      value={{
        customer,
        signIn: setCustomer,
        signOut: () => setCustomer(null),
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth() {
  const auth = useContext(AuthContext);

  if (!auth) {
    throw new Error("useAuth must be used inside AuthProvider");
  }

  return auth;
}
