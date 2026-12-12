using System.Linq.Expressions;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Entities;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Business.Mapping;

/// <summary>LINQ projections translated to SQL by the data provider (no entity is ever handed to a view).</summary>
internal static class Projections
{
    public static readonly Expression<Func<Product, ProductCardDto>> ProductCard = p => new ProductCardDto(
        p.Id,
        p.Code,
        p.Name,
        p.Company,
        p.PackSize,
        p.Form,
        p.Price,
        p.StockQuantity,
        p.Category != null ? p.Category.Slug : null,
        p.Category != null ? p.Category.Name : "Uncategorised",
        p.ImagePath ?? BusinessRules.DefaultImage,
        p.PharmacyId,
        p.Pharmacy.Code,
        p.Pharmacy.Name,
        p.Pharmacy.City,
        p.ExpiryDate);

    public static readonly Expression<Func<OrderItem, ManagedOrderLineDto>> ManagedLine = i => new ManagedOrderLineDto(
        i.Id,
        i.Order.OrderNumber,
        i.Order.PlacedAt,
        i.Order.CustomerName,
        i.Order.Customer.Email,
        i.Order.Customer.Phone,
        i.Order.DeliveryAddress,
        i.ItemName,
        i.UnitPrice,
        i.Quantity,
        i.LineTotal,
        i.Status,
        i.Pharmacy.Code,
        i.Pharmacy.Name);

    public static readonly Expression<Func<OrderItem, RecentOrderLineDto>> RecentLine = i => new RecentOrderLineDto(
        i.Id,
        i.Order.OrderNumber,
        i.Order.PlacedAt,
        i.Order.CustomerName,
        i.ItemName,
        i.Quantity,
        i.LineTotal,
        i.Status,
        i.Pharmacy.Code);

    public static readonly Expression<Func<Pharmacy, PharmacyDto>> Pharmacy = p => new PharmacyDto(
        p.Id,
        p.Code,
        p.Username,
        p.Name,
        p.Email,
        p.Address,
        p.City,
        p.ZipCode,
        p.Phone,
        p.Latitude,
        p.Longitude,
        p.MapsUrl,
        p.IsAdmin,
        p.CreatedAt,
        p.Products.Count,
        p.PasswordHash == null);

    public static readonly Expression<Func<Product, StockAlertDto>> StockAlert = p => new StockAlertDto(
        p.Id, p.Code, p.Name, p.StockQuantity, p.ExpiryDate, p.Pharmacy.Name);
}
