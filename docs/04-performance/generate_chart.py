import glob
import os
import re

import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
import pandas as pd


def main():
    raw_files = sorted(glob.glob("docs/04-performance/raw/*_stats.csv"))
    if not raw_files:
        raise SystemExit("No Locust CSV files found in docs/04-performance/raw/")

    rows = []
    for path in raw_files:
        base = os.path.basename(path)
        m = re.match(r"u(\d+)_run(\d+)_stats\.csv", base)
        if not m:
            continue
        users, run = int(m.group(1)), int(m.group(2))
        df = pd.read_csv(path)
        for endpoint in ["Aggregated", "getAssignment", "generate-timetable"]:
            match = df[df["Name"] == endpoint]
            if match.empty:
                continue
            r = match.iloc[0]
            reqs = int(r["Request Count"])
            fails = int(r["Failure Count"])
            error_pct = (fails / reqs * 100.0) if reqs > 0 else 0.0
            rows.append(
                {
                    "users": users,
                    "run": run,
                    "endpoint": endpoint,
                    "requests": reqs,
                    "failures": fails,
                    "error_pct": round(error_pct, 2),
                    "rps": round(float(r["Requests/s"]), 2),
                    "p50_ms": round(float(r["50%"]), 2),
                    "p95_ms": round(float(r["95%"]), 2),
                    "p99_ms": round(float(r["99%"]), 2),
                }
            )

    summary = pd.DataFrame(rows).sort_values(["endpoint", "users", "run"])
    summary.to_csv("docs/04-performance/summary.csv", index=False)

    agg = summary[summary["endpoint"] == "Aggregated"]
    by_users = agg.groupby("users", as_index=False)[["p95_ms", "rps", "error_pct"]].mean()

    get_df = summary[summary["endpoint"] == "getAssignment"].groupby("users", as_index=False)["p95_ms"].mean()
    gen_df = summary[summary["endpoint"] == "generate-timetable"].groupby("users", as_index=False)["p95_ms"].mean()

    fig, axes = plt.subplots(1, 3, figsize=(15, 4.5))

    axes[0].plot(get_df["users"], get_df["p95_ms"], marker="o", label="getAssignment p95")
    axes[0].plot(gen_df["users"], gen_df["p95_ms"], marker="s", label="generate-timetable p95")
    axes[0].axhline(500, color="green", linestyle="--", linewidth=1, label="getAssignment SLA (500ms)")
    axes[0].set_title("Mean p95 Latency by Load Level")
    axes[0].set_xlabel("Concurrent Users")
    axes[0].set_ylabel("p95 Latency (ms)")
    axes[0].set_xticks([1, 10, 30])
    axes[0].legend(fontsize=8)
    axes[0].grid(True, alpha=0.3)

    axes[1].bar(by_users["users"].astype(str), by_users["rps"], color="#4f46e5")
    axes[1].axhline(5, color="green", linestyle="--", linewidth=1, label="Target >= 5 req/s")
    axes[1].set_title("Mean Throughput (Aggregated)")
    axes[1].set_xlabel("Concurrent Users")
    axes[1].set_ylabel("Requests / sec")
    axes[1].legend(fontsize=8)
    axes[1].grid(True, axis="y", alpha=0.3)

    axes[2].bar(by_users["users"].astype(str), by_users["error_pct"], color="#dc2626")
    axes[2].axhline(1.0, color="green", linestyle="--", linewidth=1, label="Max 1% error")
    axes[2].set_title("Mean Error Rate (Aggregated)")
    axes[2].set_xlabel("Concurrent Users")
    axes[2].set_ylabel("Error Rate (%)")
    axes[2].legend(fontsize=8)
    axes[2].grid(True, axis="y", alpha=0.3)

    plt.suptitle("timetable_scheduler — Locust Load Test Summary (3 runs per level)", fontweight="bold")
    plt.tight_layout()
    plt.savefig("docs/04-performance/chart.png", dpi=150)
    print("Wrote docs/04-performance/summary.csv and docs/04-performance/chart.png")
    print(summary.to_string(index=False))


if __name__ == "__main__":
    main()
