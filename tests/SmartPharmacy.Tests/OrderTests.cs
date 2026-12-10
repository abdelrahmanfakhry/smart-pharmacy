using SmartPharmacy.Core.Entities;
using SmartPharmacy.Core.Enums;
using Xunit;

namespace SmartPharmacy.Tests;

public class OrderTests
{
    private static int ProductId(TestContext t, string code) => t.One<Product>(p => p.Code == code).Id;
    private static int CustomerId(TestContext t) => t.One<Customer>(c => c.Email == "demo@smartpharmacy.com").Id;

    [Fact]
    public async Task Checkout_creates_one_order_with_lines_per_pharmacy_and_deducts_stock()
    {
        var t = new TestContext();
        var calpol = ProductId(t, "m105");   // p101, 14 in stock, 30.00
        var dencorub = ProductId(t, "m109"); // p102, 12 in stock, 150.00
        Assert.True((await t.Cart.AddAsync(calpol, 2)).Succeeded);
        Assert.True((await t.Cart.AddAsync(dencorub, 1)).Succeeded);

        var result = await t.Orders.CheckoutCartAsync(CustomerId(t));

        Assert.True(result.Succeeded);
        var order = t.One<Order>(o => o.OrderNumber == result.Value);
        Assert.Equal(2, order.Items.Count);
        Assert.Equal(210.00m, order.Total);
        Assert.Equal("8 Nasr Street", order.DeliveryAddress);
        Assert.All(order.Items, i => Assert.Equal(OrderStatus.Pending, i.Status));
        Assert.Equal(12, t.One<Product>(p => p.Code == "m105").StockQuantity);
        Assert.Equal(11, t.One<Product>(p => p.Code == "m109").StockQuantity);
        Assert.Equal(2, t.Db.Table<StockMovement>().Count(m => m.Type == StockMovementType.Sale));
        Assert.Empty(t.CartStore.GetLines());
        Assert.StartsWith("20261210", result.Value.ToString());
    }

    [Fact]
    public async Task Ordering_more_than_the_stock_fails_and_changes_nothing()
    {
        var t = new TestContext();
        var before = t.Db.Table<Order>().Count;
        var result = await t.Orders.BuyNowAsync(CustomerId(t), ProductId(t, "m116"), 8); // 7 in stock

        Assert.False(result.Succeeded);
        Assert.Contains("Only 7", result.Error);
        Assert.Equal(before, t.Db.Table<Order>().Count);
        Assert.Equal(7, t.One<Product>(p => p.Code == "m116").StockQuantity);
    }

    [Fact]
    public async Task Cart_caps_quantity_at_available_stock()
    {
        var t = new TestContext();
        var id = ProductId(t, "m116");
        var r = await t.Cart.AddAsync(id, 50);
        Assert.False(r.Succeeded);
        Assert.Equal(7, t.CartStore.GetLines()[id]);
    }

    [Fact]
    public async Task Cancelling_returns_stock_and_reopening_takes_it_again()
    {
        var t = new TestContext();
        var number = (await t.Orders.BuyNowAsync(CustomerId(t), ProductId(t, "m105"), 4)).Value;
        var line = t.One<Order>(o => o.OrderNumber == number).Items.Single();
        var p101 = t.One<Pharmacy>(p => p.Code == "p101").Id;
        Assert.Equal(10, t.One<Product>(p => p.Code == "m105").StockQuantity);

        Assert.True((await t.Orders.UpdateLineStatusAsync(line.Id, OrderStatus.Cancelled, p101, "test")).Succeeded);
        Assert.Equal(14, t.One<Product>(p => p.Code == "m105").StockQuantity);

        Assert.True((await t.Orders.UpdateLineStatusAsync(line.Id, OrderStatus.Confirmed, p101, "test")).Succeeded);
        Assert.Equal(10, t.One<Product>(p => p.Code == "m105").StockQuantity);

        // Changing between non-cancelled states does not touch stock.
        Assert.True((await t.Orders.UpdateLineStatusAsync(line.Id, OrderStatus.Delivered, p101, "test")).Succeeded);
        Assert.Equal(10, t.One<Product>(p => p.Code == "m105").StockQuantity);
    }

    [Fact]
    public async Task Reopening_a_cancelled_line_fails_when_stock_is_gone()
    {
        var t = new TestContext();
        var number = (await t.Orders.BuyNowAsync(CustomerId(t), ProductId(t, "m116"), 5)).Value;
        var line = t.One<Order>(o => o.OrderNumber == number).Items.Single();
        await t.Orders.UpdateLineStatusAsync(line.Id, OrderStatus.Cancelled, null, "admin");
        await t.Orders.BuyNowAsync(CustomerId(t), ProductId(t, "m116"), 7); // takes all 7

        var reopen = await t.Orders.UpdateLineStatusAsync(line.Id, OrderStatus.Pending, null, "admin");
        Assert.False(reopen.Succeeded);
        Assert.Equal(OrderStatus.Cancelled, t.One<OrderItem>(i => i.Id == line.Id).Status);
    }

    [Fact]
    public async Task A_pharmacy_cannot_update_another_pharmacys_line()
    {
        var t = new TestContext();
        var line = t.Db.Table<OrderItem>().First(i => i.Pharmacy.Code == "p101");
        var p103 = t.One<Pharmacy>(p => p.Code == "p103").Id;
        var r = await t.Orders.UpdateLineStatusAsync(line.Id, OrderStatus.Delivered, p103, "intruder");
        Assert.False(r.Succeeded);
        Assert.NotEqual(OrderStatus.Delivered, line.Status);
    }

    [Fact]
    public async Task Customer_sees_only_own_orders_and_invoices()
    {
        var t = new TestContext();
        var sara = t.One<Customer>(c => c.Email == "sara@test.com").Id;
        var orders = await t.Orders.GetCustomerOrdersAsync(sara);
        Assert.Single(orders);
        Assert.Equal(500002, orders[0].OrderNumber);
        Assert.Null(await t.Orders.GetCustomerOrderAsync(sara, 500001)); // demo user's order
        Assert.NotNull(await t.Orders.GetCustomerOrderAsync(sara, 500002));
    }

    [Fact]
    public async Task Legacy_orders_are_grouped_and_totals_recomputed()
    {
        var t = new TestContext();
        var demo = CustomerId(t);
        var orders = await t.Orders.GetCustomerOrdersAsync(demo);
        Assert.Equal(4, orders.Count);
        var cart = orders.Single(o => o.OrderNumber == 2026030790);
        Assert.Equal(2, cart.ItemCount);
        Assert.Equal(400m, cart.Total); // legacy rows said 30 and 370
        Assert.Equal(OrderStatus.Pending, cart.OverallStatus); // least advanced of pending + confirmed
    }

    [Fact]
    public async Task Admin_deleting_a_line_restocks_and_recomputes_the_order_total()
    {
        var t = new TestContext();
        var order = t.One<Order>(o => o.OrderNumber == 500001);
        var calpolLine = order.Items.Single(i => i.ItemName == "Calpol 650 mg tablet");
        var stockBefore = t.One<Product>(p => p.Code == "m105").StockQuantity;

        Assert.True((await t.Orders.DeleteLineAsync(calpolLine.Id, "admin")).Succeeded);

        Assert.Equal(98m, t.One<Order>(o => o.OrderNumber == 500001).Total);
        Assert.Equal(stockBefore + 2, t.One<Product>(p => p.Code == "m105").StockQuantity);
    }

    [Fact]
    public async Task Order_lines_page_counts_statuses_and_excludes_cancelled_revenue()
    {
        var t = new TestContext();
        var p101 = t.One<Pharmacy>(p => p.Code == "p101").Id;
        var page = await t.Orders.GetOrderLinesAsync(new Core.Models.OrderLineQuery(null, null), p101);
        Assert.Equal(6, page.Lines.TotalCount);
        Assert.Equal(5, page.StatusCounts[OrderStatus.Pending]);
        Assert.Equal(1, page.StatusCounts[OrderStatus.Confirmed]);
        Assert.Equal(60 + 98 + 30 + 370 + 60 + 468m, page.Revenue);

        var line = t.Db.Table<OrderItem>().First(i => i.PharmacyId == p101 && i.LineTotal == 468m);
        await t.Orders.UpdateLineStatusAsync(line.Id, OrderStatus.Cancelled, p101, "x");
        page = await t.Orders.GetOrderLinesAsync(new Core.Models.OrderLineQuery(null, OrderStatus.Cancelled), p101);
        Assert.Equal(1, page.Lines.TotalCount);
        Assert.Equal(60 + 98 + 30 + 370 + 60m, page.Revenue);
    }
}
