using SmartPharmacy.Core.Interfaces;

namespace SmartPharmacy.Business.Services;

public sealed class SystemClock : IClock
{
    public DateTime UtcNow => DateTime.UtcNow;
}
