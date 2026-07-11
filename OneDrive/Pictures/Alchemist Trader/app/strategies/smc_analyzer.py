import pandas as pd
import numpy as np


class SMCAnalyzer:
    def __init__(self, df: pd.DataFrame):
        self.df = df.copy()

    def identify_swing_points(self, left_bars=3, right_bars=3):
        df = self.df
        df['is_swing_high'] = False
        df['is_swing_low'] = False
        df['swing_high_price'] = np.nan
        df['swing_low_price'] = np.nan

        for i in range(left_bars, len(df) - right_bars):
            is_high = True
            is_low = True
            for j in range(1, left_bars + 1):
                if df['high'].iloc[i] <= df['high'].iloc[i - j] or df['high'].iloc[i] <= df['high'].iloc[i + j]:
                    is_high = False
                if df['low'].iloc[i] >= df['low'].iloc[i - j] or df['low'].iloc[i] >= df['low'].iloc[i + j]:
                    is_low = False

            if is_high:
                df.at[df.index[i], 'is_swing_high'] = True
                df.at[df.index[i], 'swing_high_price'] = df['high'].iloc[i]
            if is_low:
                df.at[df.index[i], 'is_swing_low'] = True
                df.at[df.index[i], 'swing_low_price'] = df['low'].iloc[i]

        self.df = df
        return self.df

    def detect_structure_breaks(self):
        """
        Swing points pawaichchi karala BOS saha CHOCH automatic identify karana algorithm eka.
        """
        df = self.df

        # Structure columns හදනවා
        df['structure_break'] = None  # BOS, CHOCH hari None
        df['market_trend'] = "BULLISH"  # Default trend එක Bullish කියලා හිතමු

        last_swing_high = None
        last_swing_low = None
        current_trend = "BULLISH"

        for i in range(len(df)):
            # 1. Swing points update කරගන්නවා
            if df['is_swing_high'].iloc[i]:
                last_swing_high = df['high'].iloc[i]
            if df['is_swing_low'].iloc[i]:
                last_swing_low = df['low'].iloc[i]

            # 2. Breakout check කරනවා (Candle Close එකෙන්)
            close_price = df['close'].iloc[i]

            # උඩ පැත්තට කඩනවා නම් (Bullish Breakout)
            if last_swing_high and close_price > last_swing_high:
                if current_trend == "BULLISH":
                    df.at[df.index[i], 'structure_break'] = "BOS"
                else:
                    df.at[df.index[i], 'structure_break'] = "CHOCH"
                    current_trend = "BULLISH"
                last_swing_high = None  # Break වුන නිසා reset කරනවා

            # පල්ලෙහා පැත්තට කඩනවා නම් (Bearish Breakout)
            elif last_swing_low and close_price < last_swing_low:
                if current_trend == "BEARISH":
                    df.at[df.index[i], 'structure_break'] = "BOS"
                else:
                    df.at[df.index[i], 'structure_break'] = "CHOCH"
                    current_trend = "BEARISH"
                last_swing_low = None  # Break වුන නිසා reset කරනවා

            df.at[df.index[i], 'market_trend'] = current_trend

        self.df = df
        return self.df

    def detect_liquidity_sweeps(self):
        """
        Liquidity Sweeps (Inducement / Fakeouts) hoyana algorithm eka.
        Candle eke wick eka previous swing ekata wada gihin, eth body eka athule close unoth eka Sweep ekak.
        """
        df = self.df
        df['liquidity_sweep'] = None  # "BULLISH_SWEEP" hari "BEARISH_SWEEP" hari

        last_swing_high = None
        last_swing_low = None

        for i in range(len(df)):
            # 1. Update recent swing points
            if df['is_swing_high'].iloc[i]:
                last_swing_high = df['high'].iloc[i]
            if df['is_swing_low'].iloc[i]:
                last_swing_low = df['low'].iloc[i]

            high_price = df['high'].iloc[i]
            low_price = df['low'].iloc[i]
            close_price = df['close'].iloc[i]

            # 2. Bearish Sweep check (Sweeping previous high liquidity)
            if last_swing_high and not df['is_swing_high'].iloc[i]:
                # Wick එක උඩට ගියා, හැබැයි close වුනේ පල්ලෙහායින් නම්
                if high_price > last_swing_high and close_price < last_swing_high:
                    df.at[df.index[i], 'liquidity_sweep'] = "BEARISH_SWEEP"

            # 3. Bullish Sweep check (Sweeping previous low liquidity)
            if last_swing_low and not df['is_swing_low'].iloc[i]:
                # Wick එක පල්ලෙහාට ගියා, හැබැයි close වුනේ උඩින් නම්
                if low_price < last_swing_low and close_price > last_swing_low:
                    df.at[df.index[i], 'liquidity_sweep'] = "BULLISH_SWEEP"

        self.df = df
        return self.df