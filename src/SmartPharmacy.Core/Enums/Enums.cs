namespace SmartPharmacy.Core.Enums;

/// <summary>Order line status. Stored as text using the legacy values (pending, confirmed, ...).</summary>
public enum OrderStatus
{
    Pending,
    Confirmed,
    Processing,
    OutForDelivery,
    Delivered,
    Cancelled
}

public enum StockMovementType
{
    InitialStock,
    ManualAdjustment,
    ProductEdit,
    Sale,
    SaleCancelled,
    SaleRestored
}

public enum UserRole
{
    Customer,
    Pharmacy,
    Admin
}
