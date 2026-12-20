from locust import HttpUser, between, task


class TimetableUser(HttpUser):
    wait_time = between(1, 3)

    @task(5)
    def view_timetable(self):
        self.client.get("/getAssignment", name="getAssignment")

    @task(1)
    def generate_timetable(self):
        self.client.get("/generate-timetable", name="generate-timetable")
