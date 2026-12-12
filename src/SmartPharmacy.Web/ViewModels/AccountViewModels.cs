using System.ComponentModel.DataAnnotations;

namespace SmartPharmacy.Web.ViewModels;

public sealed class LoginViewModel
{
    [Required(ErrorMessage = "Please enter your email.")]
    [EmailAddress(ErrorMessage = "Please enter a valid email address.")]
    [StringLength(120)]
    [Display(Name = "Email address")]
    public string Email { get; set; } = string.Empty;

    [Required(ErrorMessage = "Please enter your password.")]
    [DataType(DataType.Password)]
    [StringLength(200)]
    public string Password { get; set; } = string.Empty;

    [Display(Name = "Keep me signed in on this device")]
    public bool RememberMe { get; set; }

    public string? ReturnUrl { get; set; }
}

public sealed class RegisterViewModel
{
    [Required, StringLength(80), Display(Name = "First name")]
    public string FirstName { get; set; } = string.Empty;

    [Required, StringLength(80), Display(Name = "Last name")]
    public string LastName { get; set; } = string.Empty;

    [Required, StringLength(80), RegularExpression(@"^[A-Za-z0-9_.\-]+$", ErrorMessage = "Use letters, numbers, dots, dashes or underscores.")]
    public string Username { get; set; } = string.Empty;

    [Required, EmailAddress, StringLength(120), Display(Name = "Email address")]
    public string Email { get; set; } = string.Empty;

    [Required, StringLength(200, MinimumLength = 6, ErrorMessage = "Password must be at least 6 characters."), DataType(DataType.Password)]
    public string Password { get; set; } = string.Empty;

    [Required, DataType(DataType.Password), Compare(nameof(Password), ErrorMessage = "Password confirmation does not match."), Display(Name = "Confirm password")]
    public string ConfirmPassword { get; set; } = string.Empty;

    [Phone, StringLength(25), Display(Name = "Phone number")]
    public string? Phone { get; set; }

    [StringLength(100)]
    public string? City { get; set; }

    [StringLength(100)]
    public string? Country { get; set; } = "Egypt";

    [StringLength(20), Display(Name = "ZIP code")]
    public string? ZipCode { get; set; }

    [StringLength(255)]
    public string? Address { get; set; }
}

public sealed class ChangePasswordViewModel
{
    [Required, DataType(DataType.Password), Display(Name = "Current password")]
    public string CurrentPassword { get; set; } = string.Empty;

    [Required, StringLength(200, MinimumLength = 6, ErrorMessage = "New password must be at least 6 characters."), DataType(DataType.Password), Display(Name = "New password")]
    public string NewPassword { get; set; } = string.Empty;

    [Required, DataType(DataType.Password), Compare(nameof(NewPassword), ErrorMessage = "Password confirmation does not match."), Display(Name = "Confirm new password")]
    public string ConfirmPassword { get; set; } = string.Empty;
}
