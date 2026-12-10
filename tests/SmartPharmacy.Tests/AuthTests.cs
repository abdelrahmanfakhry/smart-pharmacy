using SmartPharmacy.Core.Entities;
using SmartPharmacy.Core.Enums;
using SmartPharmacy.Core.Models;
using Xunit;

namespace SmartPharmacy.Tests;

public class AuthTests
{
    [Fact]
    public async Task Legacy_plain_text_password_signs_in_once_and_is_rehashed()
    {
        var t = new TestContext();
        var result = await t.Auth.SignInCustomerAsync("demo@smartpharmacy.com", "123456");

        Assert.True(result.Succeeded);
        Assert.Equal(UserRole.Customer, result.Value!.Role);
        var customer = t.One<Customer>(c => c.Email == "demo@smartpharmacy.com");
        Assert.Null(customer.LegacyPassword);
        Assert.NotNull(customer.PasswordHash);
        Assert.StartsWith("AQAAAA", customer.PasswordHash!); // ASP.NET Core Identity v3 format

        // The same password still works against the new hash; a wrong one does not.
        Assert.True((await t.Auth.SignInCustomerAsync("demo@smartpharmacy.com", "123456")).Succeeded);
        Assert.False((await t.Auth.SignInCustomerAsync("demo@smartpharmacy.com", "1234567")).Succeeded);
    }

    [Fact]
    public async Task Wrong_password_and_unknown_email_get_the_same_message()
    {
        var t = new TestContext();
        var wrong = await t.Auth.SignInCustomerAsync("demo@smartpharmacy.com", "nope");
        var unknown = await t.Auth.SignInCustomerAsync("nobody@example.com", "nope");
        Assert.False(wrong.Succeeded);
        Assert.Equal(wrong.Error, unknown.Error);
        Assert.NotNull(t.One<Customer>(c => c.Email == "demo@smartpharmacy.com").LegacyPassword); // untouched
    }

    [Fact]
    public async Task Admin_pharmacy_account_signs_in_with_admin_role()
    {
        var t = new TestContext();
        var admin = await t.Auth.SignInPharmacyAsync("admin@smartpharmacy.com", "123456");
        var pharmacy = await t.Auth.SignInPharmacyAsync("pharmacy@smartpharmacy.com", "123456");
        Assert.Equal(UserRole.Admin, admin.Value!.Role);
        Assert.Equal(UserRole.Pharmacy, pharmacy.Value!.Role);
        Assert.Equal("p101", pharmacy.Value.PharmacyCode);
    }

    [Fact]
    public async Task Customer_cannot_sign_in_on_the_pharmacy_login()
    {
        var t = new TestContext();
        Assert.False((await t.Auth.SignInPharmacyAsync("demo@smartpharmacy.com", "123456")).Succeeded);
    }

    [Fact]
    public async Task Bcrypt_legacy_hash_is_rejected_and_needs_a_reset()
    {
        var t = new TestContext();
        var p = t.One<Pharmacy>(x => x.Code == "p102");
        p.LegacyPassword = "$2y$10$abcdefghijklmnopqrstuuJ8qQ8B6yI6y8m3cZ5K2ZQe9b4P5pX5m";
        Assert.False((await t.Auth.SignInPharmacyAsync("healthplus@smartpharmacy.com", "123456")).Succeeded);
    }

    [Fact]
    public async Task Registration_validates_and_rejects_duplicates()
    {
        var t = new TestContext();
        var ok = await t.Auth.RegisterCustomerAsync(new CustomerRegistration
        {
            FirstName = "Mona", LastName = "Ali", Username = "mona", Email = "mona@example.com", Password = "secret1", City = "Giza"
        });
        Assert.True(ok.Succeeded);
        var saved = t.One<Customer>(c => c.Email == "mona@example.com");
        Assert.Equal("Egypt", saved.Country);
        Assert.NotEqual("secret1", saved.PasswordHash);

        var dup = await t.Auth.RegisterCustomerAsync(new CustomerRegistration { FirstName = "X", LastName = "Y", Username = "sara", Email = "x@example.com", Password = "secret1" });
        Assert.False(dup.Succeeded);

        var weak = await t.Auth.RegisterCustomerAsync(new CustomerRegistration { FirstName = "X", LastName = "Y", Username = "zz", Email = "bad-email", Password = "123" });
        Assert.Equal(2, weak.Errors.Count);
    }

    [Fact]
    public async Task Change_password_requires_the_current_one()
    {
        var t = new TestContext();
        var id = t.One<Customer>(c => c.Email == "sara@test.com").Id;
        Assert.False((await t.Auth.ChangeCustomerPasswordAsync(id, "wrong", "newpass1")).Succeeded);
        Assert.True((await t.Auth.ChangeCustomerPasswordAsync(id, "123456", "newpass1")).Succeeded);
        Assert.True((await t.Auth.SignInCustomerAsync("sara@test.com", "newpass1")).Succeeded);
        Assert.False((await t.Auth.SignInCustomerAsync("sara@test.com", "123456")).Succeeded);
    }

    [Fact]
    public async Task Demoted_admin_is_no_longer_valid_as_admin()
    {
        var t = new TestContext();
        var admin = (await t.Auth.SignInPharmacyAsync("admin@smartpharmacy.com", "123456")).Value!;
        Assert.True(await t.Auth.IsStillValidAsync(admin));
        t.One<Pharmacy>(p => p.Code == "p999").IsAdmin = false;
        Assert.False(await t.Auth.IsStillValidAsync(admin));
    }
}
