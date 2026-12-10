using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.Mvc.Filters;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Web.Security;

namespace SmartPharmacy.Web.Filters;

/// <summary>Puts the cart unit count in ViewData for the customer navigation badge.</summary>
public sealed class CartCountFilter : IAsyncResultFilter
{
    private readonly CurrentUser _user;
    private readonly ICartService _cart;

    public CartCountFilter(CurrentUser user, ICartService cart)
    {
        _user = user;
        _cart = cart;
    }

    public async Task OnResultExecutionAsync(ResultExecutingContext context, ResultExecutionDelegate next)
    {
        if (_user.IsCustomer && context.Result is ViewResult view)
        {
            view.ViewData["CartCount"] = _cart.CountUnits();
        }
        await next();
    }
}
