import pandas as pd


class SignalEngine:
    """
    SMC දත්ත සහ Golden Zone භාවිතා කර අවසාන Buy/Sell තීරණය ලබාදෙන Class එක.
    """

    def __init__(self, df: pd.DataFrame, current_trend: str, golden_zone: dict):
        self.df = df
        self.current_trend = current_trend
        self.golden_zone = golden_zone

    def generate_signal(self):
        # අන්තිම කෑන්ඩ්ල් එකේ දැනට තියෙන මිල (Close price)
        current_price = self.df['close'].iloc[-1]

        # අන්තිම කෑන්ඩ්ල්ස් 5 ඇතුලත Liquidity Sweep එකක් වෙලාද කියලා බලනවා
        recent_sweeps = self.df['liquidity_sweep'].tail(5).dropna().tolist()

        action = "HOLD"
        reason = "Waiting for perfect setup..."

        # Golden Zone එක තියෙනවා නම් විතරක් ඉස්සරහට යනවා
        if self.golden_zone:
            z_1 = self.golden_zone['entry_start_618']
            z_2 = self.golden_zone['entry_end_786']

            # මිල Zone එක ඇතුලෙද බලන්න ලේසිම ක්‍රමය (අවම සහ උපරිම අගයන් අතර)
            zone_high = max(z_1, z_2)
            zone_low = min(z_1, z_2)
            price_in_zone = zone_low <= current_price <= zone_high

            # --- BUY LOGIC (Sniper Long) ---
            if self.current_trend == "BULLISH" and "BULLISH_SWEEP" in recent_sweeps:
                if price_in_zone:
                    action = "STRONG BUY"
                    reason = "Bullish Trend + Liquidity Swept + Price in Golden Zone"
                else:
                    reason = f"Bullish Sweep detected. Waiting for price to enter Golden Zone ({zone_low} - {zone_high})"

            # --- SELL LOGIC (Sniper Short) ---
            elif self.current_trend == "BEARISH" and "BEARISH_SWEEP" in recent_sweeps:
                if price_in_zone:
                    action = "STRONG SELL"
                    reason = "Bearish Trend + Liquidity Swept + Price in Golden Zone"
                else:
                    reason = f"Bearish Sweep detected. Waiting for price to enter Golden Zone ({zone_low} - {zone_high})"

        return {
            "action": action,
            "reason": reason,
            "current_price": current_price
        }