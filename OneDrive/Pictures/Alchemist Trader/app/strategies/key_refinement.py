class KeyRefinement:
    """
    Alchemist Strategy එකට අදාල Fibonacci Golden Zones සහ entry levels ගණනය කරන Class එක.
    """

    def __init__(self, swing_high: float, swing_low: float):
        self.swing_high = swing_high
        self.swing_low = swing_low

    def get_fib_golden_zone(self, trend: str):
        """
        0.618 සහ 0.786 අතර තියෙන 'Golden Zone' එක Calculate කිරීම.
        """
        # Swing එකේ සම්පූර්ණ දුර
        price_range = self.swing_high - self.swing_low

        if trend == "BULLISH":
            # Bullish නම් අඩුවෙන්නේ උඩ ඉඳන් පල්ලෙහාට (Retracement down)
            fib_618 = self.swing_high - (price_range * 0.618)
            fib_786 = self.swing_high - (price_range * 0.786)
        else:
            # Bearish නම් වැඩිවෙන්නේ පල්ලෙහා ඉඳන් උඩට (Retracement up)
            fib_618 = self.swing_low + (price_range * 0.618)
            fib_786 = self.swing_low + (price_range * 0.786)

        return {
            "entry_start_618": round(fib_618, 2),
            "entry_end_786": round(fib_786, 2)
        }