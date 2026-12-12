using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Entities;
using SmartPharmacy.Core.Models;
using Xunit;

namespace SmartPharmacy.Tests;

public class AdministrationTests
{
    [Fact]
    public async Task Category_with_products_cannot_be_deleted_but_an_empty_one_can()
    {
        var t = new TestContext();
        var general = t.One<Category>(c => c.Slug == "general_purpose").Id;
        var homeopathy = t.One<Category>(c => c.Slug == "homeopathy").Id;
        Assert.False((await t.Categories.DeleteAsync(general)).Succeeded);
        Assert.True((await t.Categories.DeleteAsync(homeopathy)).Succeeded);
    }

    [Fact]
    public async Task Category_slugs_are_normalised_and_unique()
    {
        var t = new TestContext();
        var created = await t.Categories.CreateAsync(new CategoryInput("Baby Care & Mothers", null, null, null, 9, true));
        Assert.True(created.Succeeded);
        Assert.Equal("baby_care_mothers", created.Value!.Slug);
        Assert.False((await t.Categories.CreateAsync(new CategoryInput("Other", "Baby Care Mothers", null, null, 1, true))).Succeeded);

        var again = await t.Categories.GetOrCreateAsync(new CategoryInput("Baby care mothers", null, null, null, 0, true));
        Assert.Equal(created.Value.Id, again.Value!.Id);
    }

    [Fact]
    public async Task Hidden_categories_are_not_listed_in_the_store()
    {
        var t = new TestContext();
        var id = t.One<Category>(c => c.Slug == "homeopathy").Id;
        await t.Categories.SetActiveAsync(id, false);
        Assert.DoesNotContain(await t.Categories.GetActiveAsync(), c => c.Id == id);
        Assert.Contains(await t.Categories.ListAsync(null), c => c.Id == id);
    }

    [Fact]
    public async Task New_pharmacy_gets_next_code_and_a_hashed_password()
    {
        var t = new TestContext();
        var r = await t.Pharmacies.CreateAsync(new PharmacyInput
        {
            Name = "Nile Pharmacy", Username = "nile", Email = "nile@example.com", City = "Aswan", Password = "secret1",
            Latitude = 24.0889m, Longitude = 32.8998m
        });
        Assert.True(r.Succeeded);
        Assert.Equal("p1000", r.Value); // PHP rule: highest existing number (p999) + 1
        var p = t.One<Pharmacy>(x => x.Code == "p1000");
        Assert.NotNull(p.PasswordHash);
        Assert.Equal("https://www.google.com/maps?q=24.0889,32.8998", p.MapsUrl);
        Assert.True((await t.Auth.SignInPharmacyAsync("nile@example.com", "secret1")).Succeeded);
    }

    [Fact]
    public async Task Admins_cannot_remove_their_own_access_or_the_last_admin()
    {
        var t = new TestContext();
        var admin = t.One<Pharmacy>(p => p.Code == "p999").Id;
        var other = t.One<Pharmacy>(p => p.Code == "p101").Id;
        Assert.False((await t.Pharmacies.SetAdminAsync(admin, false, admin)).Succeeded);
        Assert.False((await t.Pharmacies.SetAdminAsync(admin, false, other)).Succeeded); // last admin
        Assert.True((await t.Pharmacies.SetAdminAsync(other, true, admin)).Succeeded);
        Assert.True((await t.Pharmacies.SetAdminAsync(admin, false, other)).Succeeded);
    }

    [Fact]
    public async Task Pharmacy_with_products_cannot_be_deleted()
    {
        var t = new TestContext();
        var admin = t.One<Pharmacy>(p => p.Code == "p999").Id;
        var p102 = t.One<Pharmacy>(p => p.Code == "p102").Id;
        var r = await t.Pharmacies.DeleteAsync(p102, admin);
        Assert.False(r.Succeeded);
        Assert.Contains("4 product", r.Error);
        Assert.False((await t.Pharmacies.DeleteAsync(admin, admin)).Succeeded);
    }

    [Fact]
    public async Task Unsafe_maps_url_is_rejected()
    {
        var t = new TestContext();
        var id = t.One<Pharmacy>(p => p.Code == "p101").Id;
        var dto = (await t.Pharmacies.GetAsync(id))!;
        var r = await t.Pharmacies.UpdateOwnProfileAsync(id, new PharmacyInput { Name = dto.Name, Username = dto.Username, City = "Cairo", MapsUrl = "javascript:alert(1)" });
        Assert.False(r.Succeeded);
    }

    [Fact]
    public async Task Customer_with_orders_cannot_be_deleted()
    {
        var t = new TestContext();
        var demo = t.One<Customer>(c => c.Email == "demo@smartpharmacy.com").Id;
        Assert.False((await t.Customers.DeleteAsync(demo)).Succeeded);

        await t.Auth.RegisterCustomerAsync(new CustomerRegistration { FirstName = "A", LastName = "B", Username = "ab", Email = "ab@example.com", Password = "secret1" });
        var ab = t.One<Customer>(c => c.Email == "ab@example.com").Id;
        Assert.True((await t.Customers.DeleteAsync(ab)).Succeeded);
    }

    [Fact]
    public async Task Customer_profile_saves_health_information()
    {
        var t = new TestContext();
        var sara = t.One<Customer>(c => c.Email == "sara@test.com").Id;
        var profile = (await t.Customers.GetProfileAsync(sara))!;
        Assert.Equal("Migraine", profile.Profile.MedicalConditions);

        profile.Profile.Allergies = "penicillin";
        profile.Profile.BloodGroup = "ab+";
        Assert.True((await t.Customers.UpdateProfileAsync(sara, profile.Profile)).Succeeded);
        var saved = (await t.Customers.GetProfileAsync(sara))!;
        Assert.Equal("penicillin", saved.Profile.Allergies);
        Assert.Equal("AB+", saved.Profile.BloodGroup);

        profile.Profile.Username = "demo_user"; // taken
        Assert.False((await t.Customers.UpdateProfileAsync(sara, profile.Profile)).Succeeded);
    }

    [Fact]
    public async Task Customer_list_includes_order_counts_and_spending()
    {
        var t = new TestContext();
        var page = await t.Customers.ListAsync(new ListQuery("Demo"));
        var demo = Assert.Single(page.Items);
        Assert.Equal(4, demo.OrderCount);
        Assert.Equal(60 + 98 + 30 + 370 + 60 + 468m, demo.TotalSpent);
    }
}
