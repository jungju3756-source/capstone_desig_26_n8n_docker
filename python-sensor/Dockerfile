FROM python:3.11-slim
WORKDIR /app
RUN pip install mysql-connector-python
COPY sensor.py .
CMD ["python", "-u", "sensor.py"]
