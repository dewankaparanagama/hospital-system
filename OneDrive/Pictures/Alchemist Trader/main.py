from fastapi import FastAPI
import numpy as np
from app.data_feeds.crypto_feed import CryptoDataFeed
from app.strategies.smc_analyzer import SMCAnalyzer
from app.strategies.key_refinement import KeyRefinement
from app.services.signal_engine import SignalEngine  # අලුතෙන් Import කරපු Master Engine එක

app = FastAPI(
    title="Alchemist Trading Engine",
    description="Institutional Orderflow & SMC Signal API",
    version="1.0.0"
)


@app.get("/")
def read_root():
    return {"status": "System Online", "message": "Welcome to Alchemist Trading API"}


@app.get("/data/{symbol}/{quote}")
def get_market_data(symbol: str, quote: str, timeframe: str = "1h", limit: int = 100):
    market_symbol = f"{symbol.upper()}/{quote.upper()}"
    feed = CryptoDataFeed(symbol=market_symbol, timeframe=timeframe)

    try:
        df = feed.fetch_data(limit=limit)

        analyzer = SMCAnalyzer(df)
        analyzer.identify_swing_points(left_bars=3, right_bars=3)
        analyzer.detect_structure_breaks()
        df_analyzed = analyzer.detect_liquidity_sweeps()

        golden_zone = None
        last_high_idx = df_analyzed['swing_high_price'].last_valid_index()
        last_low_idx = df_analyzed['swing_low_price'].last_valid_index()

        recent_high = df_analyzed['swing_high_price'].loc[last_high_idx] if last_high_idx is not None else None
        recent_low = df_analyzed['swing_low_price'].loc[last_low_idx] if last_low_idx is not None else None

        current_trend = df_analyzed['market_trend'].iloc[-1]

        if recent_high and recent_low:
            refinement = KeyRefinement(swing_high=recent_high, swing_low=recent_low)
            golden_zone = refinement.get_fib_golden_zone(trend=current_trend)

        # --- MASTER SIGNAL ENGINE ---
        engine = SignalEngine(df=df_analyzed, current_trend=current_trend, golden_zone=golden_zone)
        final_signal = engine.generate_signal()
        # ----------------------------

        df_final = df_analyzed.replace({np.nan: None})
        data_dict = df_final.to_dict(orient="records")

        return {
            "status": "Success",
            "symbol": market_symbol,
            "timeframe": timeframe,
            "current_trend": current_trend,
            "sniper_entry_zone": golden_zone,
            "FINAL_SIGNAL": final_signal,  # අවසාන තීරණය මෙතනින් එලියට දෙනවා!
            "data_points": len(data_dict),
            "data": data_dict
        }
    except Exception as e:
        return {"status": "Error", "message": str(e)}