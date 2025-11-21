export interface Property {
  id: number;
  name: string;
  slug: string;
  description: string;
  address: string;
  city: string;
  country: string;
  latitude: number | null;
  longitude: number | null;
  maxOccupancy: number;
  amenities: string[];
  photos?: string[];
  units: Unit[];
  availableUnitsCount?: number;
  totalCapacity?: number;
  isAvailable?: boolean;
  owner?: {
    id: number;
    firstName: string;
    lastName: string;
    email: string;
    photo?: string;
  };
  averageRating?: number;
  totalReviews?: number;
}

export interface Unit {
  id: number;
  label: string;
  floorArea: number;
  bedrooms: number;
  bathrooms: number;
  monthlyRent: string;
  status: string;
  photos: string[];
  property?: Property;
}

export interface Booking {
  id: number;
  startDate: string;
  endDate: string;
  status: string;
  occupants: number;
  notes: string | null;
  unit?: Unit;
  tenant?: {
    id: number;
    email: string;
    firstName: string;
    lastName: string;
  };
}

export interface CreateBookingPayload {
  unitId: number;
  startDate: string;
  endDate: string;
  occupants: number;
  notes?: string;
}

export interface LoginResponse {
  user: {
    id: number;
    email: string;
    roles: string[];
    photo?: string;
    firstName?: string;
    lastName?: string;
  };
  token?: string;
}

